<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\BlogCategory;
use App\Models\Blog;
use App\Models\District;
use App\Helpers\PosHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CekOngkirController extends Controller
{
    public function __construct() {
        // Staff Permission Check

        // $this->middleware(['permission:view_blogs'])->only('index');
        // $this->middleware(['permission:add_blog'])->only('create');
        // $this->middleware(['permission:edit_blog'])->only('edit');
        // $this->middleware(['permission:delete_blog'])->only('destroy');
        // $this->middleware(['permission:publish_blog'])->only('change_status');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function index() {
         $blogs = Blog::where('status', 1)->orderBy('created_at', 'desc')->paginate(12);
         return view("frontend.cek_ongkir.index", compact('blogs'));
     }

     public function getOnkirPrice(Request $request)
     {
         $PosHelper = new PosHelper;
         $customerid = $PosHelper->getCustomerID();
         $fee = $PosHelper->getFee([
              "customerid" => $customerid,
              "desttypeid" => "1",
              "itemtypeid" => "1",
              "shipperzipcode" => $request['district_pengirim'], //awal
              "receiverzipcode" => $request['district_penerima'], //akhir
              "weight" => $request['weight'],
              "length" => $request['length'],
              "width" => $request['width'],
              "height" => $request['height'],
              "diameter" => 0,
              "valuegoods" => $request['valuegoods'],
          ]);
          if(!isset($fee[0])){
            $fee = [$fee];
          }
         return \Response::json($fee);
     }

     public function findkecamatanongkir(Request $request)
     {
         $term = trim($request->q);

         if (empty($term)) {
             return \Response::json([]);
         }

         $model = District::where('id', '!=',  null);
         if ($term != "" || $term != null) {
              $model->where('city', 'like', '' . $term . '%');
              $model->orWhere('name', 'like', '' . $term . '%');
              $model->orWhere('kelurahan', 'like', '' . $term . '%');
              $model->orWhere('kodepos', 'like', '%' . $term . '%');
              $model->orWhere('province', 'like', '' . $term . '%');
         }
         $datas = $model->limit(100)->get();

         $data_tags = [];

         foreach ($datas as $data) {
             $data_tags[] = ['id' => $data->kodepos, 'text' => $data->kodepos .", ".$data->kelurahan .", ".$data->name .", ".  $data->kabupaten ." ". $data->city.", ".  $data->province];
         }

         return \Response::json($data_tags);
     }

     public function quotePos(Request $request): JsonResponse
     {
         $validated = $request->validate([
             'postal_code' => ['required', 'string', 'max:20'],
             'items' => ['required', 'array', 'min:1'],
             'items.*.product_id' => ['nullable', 'integer'],
             'items.*.qty' => ['required', 'integer', 'min:1'],
             'items.*.price' => ['nullable', 'integer', 'min:0'],
         ]);

         $postalCode = trim((string) $validated['postal_code']);
         $postalCode = preg_replace('/\D+/', '', $postalCode) ?? $postalCode;

         if (strlen($postalCode) < 5) {
             return response()->json([
                 'message' => 'Kode pos tujuan tidak valid.',
             ], 422);
         }

         $postalCode = substr($postalCode, 0, 5);

         $postalExists = District::query()->where('kodepos', $postalCode)->exists();
         if (! $postalExists) {
             return response()->json([
                 'message' => 'Kode pos tujuan tidak ditemukan di data wilayah.',
             ], 422);
         }

         $metrics = $this->buildShipmentMetrics($validated['items']);

         $shipperZipcode = (string) config('services.pos.shipper_zipcode', '');
         if ($shipperZipcode === '') {
             return response()->json([
                 'message' => 'Konfigurasi POS shipper zipcode belum diisi.',
             ], 500);
         }

         $posHelper = new PosHelper();
         $fee = $posHelper->getFee([
             'customerid' => $posHelper->getCustomerID(),
             'desttypeid' => '1',
             'itemtypeid' => '1',
             'shipperzipcode' => $shipperZipcode,
             'receiverzipcode' => $postalCode,
             'weight' => $metrics['weight'],
             'length' => $metrics['length'],
             'width' => $metrics['width'],
             'height' => $metrics['height'],
             'diameter' => 0,
             'valuegoods' => $metrics['valuegoods'],
         ]);

         $options = collect(is_array($fee) ? $fee : [])
             ->map(function ($row) {
                 $cost = (int) (($row['totalFee'] ?? null) ?? ($row['fee'] ?? 0));

                 return [
                     'service_code' => (string) ($row['serviceCode'] ?? ''),
                     'service_name' => (string) ($row['serviceName'] ?? ''),
                     'cost' => max(0, $cost),
                     'estimation' => (string) ($row['estimation'] ?? ''),
                     'notes' => (string) ($row['notes'] ?? ''),
                 ];
             })
             ->filter(fn ($row) => $row['service_code'] !== '' && $row['service_name'] !== '')
             ->sortBy('cost')
             ->values()
             ->all();

         if (empty($options)) {
             return response()->json([
                 'message' => 'Ongkir POS tidak tersedia untuk tujuan ini.',
             ], 422);
         }

         $quoteToken = Str::uuid()->toString();
         $cacheKey = 'checkout:shipping_quote:' . $quoteToken;
         Cache::put($cacheKey, [
             'postal_code' => $postalCode,
             'shipper_zipcode' => $shipperZipcode,
             'metrics' => $metrics,
             'options' => $options,
             'created_at' => now()->toIso8601String(),
         ], now()->addMinutes(30));

         return response()->json([
             'message' => 'Berhasil menghitung ongkir POS.',
             'quote_token' => $quoteToken,
             'expires_in_seconds' => 1800,
             'postal_code' => $postalCode,
             'options' => $options,
         ]);
     }

     private function buildShipmentMetrics(array $items): array
     {
         $defaultWeight = max(1, (int) config('services.pos.default_weight', 500));
         $defaultLength = max(1, (int) config('services.pos.default_length', 10));
         $defaultWidth = max(1, (int) config('services.pos.default_width', 10));
         $defaultHeight = max(1, (int) config('services.pos.default_height', 10));

         $totalWeight = 0;
         $totalValue = 0;

         foreach ($items as $item) {
             $qty = max(1, (int) ($item['qty'] ?? 1));
             $productWeight = $defaultWeight;

             $productId = $item['product_id'] ?? null;
             if (is_numeric($productId)) {
                 $weightRaw = Product::query()->whereKey((int) $productId)->value('weight');
                 $parsed = $this->parseNumericWeight($weightRaw);
                 if ($parsed > 0) {
                     $productWeight = $parsed;
                 }
             }

             $totalWeight += ($productWeight * $qty);
             $totalValue += max(0, (int) ($item['price'] ?? 0)) * $qty;
         }

         return [
             'weight' => max(1, (int) ceil($totalWeight)),
             'length' => $defaultLength,
             'width' => $defaultWidth,
             'height' => $defaultHeight,
             'valuegoods' => max(0, (int) $totalValue),
         ];
     }

     private function parseNumericWeight($value): int
     {
         if ($value === null) {
             return 0;
         }

         if (is_numeric($value)) {
             return (int) ceil((float) $value);
         }

         $normalized = str_replace(',', '.', (string) $value);
         $numeric = preg_replace('/[^0-9.]+/', '', $normalized);
         if (! is_string($numeric) || $numeric === '') {
             return 0;
         }

         return (int) ceil((float) $numeric);
     }

}
