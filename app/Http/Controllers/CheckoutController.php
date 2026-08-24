<?php

namespace App\Http\Controllers;

use App\Utility\PayfastUtility;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Address;
use App\Models\Carrier;
use App\Models\CombinedOrder;
use App\Models\Product;
use App\Models\Bank;
use App\Models\UserRekening;
use App\Utility\PayhereUtility;
use App\Utility\NotificationUtility;
use Session;
use Auth;
use App\Models\District;
use App\Models\Shop;
use App\Helpers\JneHelper;
use App\Helpers\PosHelper;
use Illuminate\Support\Facades\DB;
use App\Helpers\KodeUnikHelper;
use Carbon\Carbon;
use App\Helpers\PaymentHelper;
use App\Helpers\XenditHelper;
use App\Helpers\EmailHelper;
use App\Helpers\RajaongkirHelper;

class CheckoutController extends Controller
{

    public function __construct()
    {
        //
    }

    //check the selected payment gateway and redirect to that controller accordingly
   /*  public function checkout(Request $request)
    {
		DB::beginTransaction();
        // Minumum order amount check
        if(get_setting('minimum_order_amount_check') == 1){
            $subtotal = 0;
            foreach (Cart::where('user_id', Auth::user()->id)->get() as $key => $cartItem){
                $product = Product::find($cartItem['product_id']);
                $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
            }
            if ($subtotal < get_setting('minimum_order_amount')) {
                flash(translate('You order amount is less then the minimum order amount'))->warning();
                return redirect()->route('home');
            }
        }
        // Minumum order amount check end

        if ($request->payment_option != null) {
            (new OrderController)->store($request);

            $request->session()->put('payment_type', 'cart_payment');

            $data['combined_order_id'] = $request->session()->get('combined_order_id');
            $request->session()->put('payment_data', $data);

            if ($request->session()->get('combined_order_id') != null) {

                // If block for Online payment, wallet and cash on delivery. Else block for Offline payment
                $decorator = __NAMESPACE__ . '\\Payment\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $request->payment_option))) . "Controller";
                if (class_exists($decorator)) {
                    return (new $decorator)->pay($request);
                }
                else {
                    $combined_order = CombinedOrder::findOrFail($request->session()->get('combined_order_id'));

					$type 		= "xendit";
					list( $kodeunik, $total ) = [0, $combined_order->grand_total];
					if( substr(strtolower( $request->payment_option ), 0, 7 ) == "banktrf" ){
						$type = "kodeunik";
						list( $kodeunik, $total ) =KodeUnikHelper::getCode( $combined_order->grand_total );
					}
					if( substr(strtolower( $request->payment_option ), 0, 7 ) == "cod" ){
						$type = "kodeunik";
						list( $kodeunik, $total ) = [ 0, $combined_order->grand_total ];
					}

					$expired    = Carbon::now()->addDays(1)->format('Y-m-d H:i:s');


					$combined_order->total 	 		  = $combined_order->grand_total;
					$combined_order->unique_code 	  = $kodeunik;
					$combined_order->grand_total      = $total;
					$combined_order->expired_at   	  = $expired;
					$combined_order->url   			  = null;
					$combined_order->payment_status   = "unpaid";


					$payment  = new PaymentHelper();
					$payment  = $payment->paymentMethod();

					$data     = [];
					foreach( $payment as $row  ){
						if( $row["payment_type"] ==  $request->payment_option ){
							$data = $row;
						}
					}

                    $manual_payment_data = array(
                        'name'   => $request->payment_option,
                        'grand_total' => $combined_order->grand_total - $kodeunik,
                        'kodeunik' => $kodeunik,
                        'amount' => $total,
                        'trx_id' => $request->trx_id,
                        'photo'  => $request->photo,
                        'type'  => $type,
                        'data'  => $data
                    );



					$url = null;
					if( $type=="xendit" ){
						$xendit 		 = new XenditHelper();
						$xenditReturned  = $xendit->createInvoice([
							'should_send_email'    => true,
							'external_id'  		   => (String)$combined_order->id,
							'payer_email'  		   =>  auth()->user()->email,
							'description'  		   => 'Invoice Transaksi Treninet #'.$combined_order->order_number,
							'amount' 	   		   => $total,
							'payment_methods' 	   => ["BCA", "BNI", "BSI", "BRI", "MANDIRI", "PERMATA", "QRIS"],
							'success_redirect_url' => url("payment/success/".encrypt($combined_order->id)),
							'failure_redirect_url' => url("payment/failure/".encrypt($combined_order->id)),
						]);
						$url 				= $xenditReturned['invoice_url'];
					}


					$orders = Order::where("combined_order_id", $combined_order->id)->get();

					foreach ($orders as $order) {
						$order->order_number 	= $combined_order->order_number;
						$order->url 			= $url;
						$order->method_pay 		= $type;
						$order->manual_payment  = 1;
						$order->expired_at 		= $expired;
						$order->manual_payment_data = json_encode($manual_payment_data);
						$order->save();
					}

					$combined_order->url   	 		  		  = $url;
					$combined_order->method_pay   	 		  = $type;
					$combined_order->manual_payment_data   	  = json_encode($manual_payment_data);
					$combined_order->save();


                    flash(translate('Your order has been placed successfully. Please submit payment information from purchase history'))->success();
					DB::commit();

					$model = new EmailHelper();
					$orders = CombinedOrder::where('id', $combined_order->id)->orderBy('created_at', 'desc')->first();;
					$model->orderdata("Order Dengan Nomor Transaksi #".$orders->order_number." telah dibuat", $orders,  auth()->user()->email, null);

                    return redirect()->route('order_confirmed');
                }
            }
        } else {
            flash(translate('Select Payment Option.'))->warning();
            return back();
        }
    } */


    //check the selected payment gateway and redirect to that controller accordingly
    public function checkout(Request $request)
    {
		DB::beginTransaction();
        // Minumum order amount check
        if(get_setting('minimum_order_amount_check') == 1){
            $subtotal = 0;
            foreach (Cart::where('user_id', Auth::user()->id)->get() as $key => $cartItem){
                $product = Product::find($cartItem['product_id']);
                $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
            }
            if ($subtotal < get_setting('minimum_order_amount')) {
                flash(translate('You order amount is less then the minimum order amount'))->warning();
                return redirect()->route('home');
            }
        }
        // Minumum order amount check end

        if ($request->payment_option != null) {
            (new OrderController)->store($request);

            $request->session()->put('payment_type', 'cart_payment');

            $data['combined_order_id'] = $request->session()->get('combined_order_id');
            $request->session()->put('payment_data', $data);

            if ($request->session()->get('combined_order_id') != null) {

                // If block for Online payment, wallet and cash on delivery. Else block for Offline payment
                $decorator = __NAMESPACE__ . '\\Payment\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $request->payment_option))) . "Controller";
                if (class_exists($decorator)) {
                    return (new $decorator)->pay($request);
                }
                else {
                    $combined_order = CombinedOrder::findOrFail($request->session()->get('combined_order_id'));

                    $payment  = new PaymentHelper();
					$type 		= "xendit";
					$combined_order->payment_status   = "unpaid";
					$delivery_status   = null;
					list( $kodeunik, $total ) = [0, $combined_order->grand_total];
					if( substr(strtolower( $request->payment_option ), 0, 7 ) == "banktrf" ){
						$type = "kodeunik";
						list( $kodeunik, $total ) =KodeUnikHelper::getCode( $combined_order->grand_total );
					}
					if( substr(strtolower( $request->payment_option ), 0, 3 ) == "cod" ){
						$type = "cod";
						list( $kodeunik, $total ) = [ "0", $combined_order->grand_total ];
                        $combined_order->payment_status   = "unpaid";
                        $delivery_status   = "confirmed";
                        $payment  = $payment->codMethod();
					}
                    else{
                        $payment  = $payment->paymentMethod();
                    }


				    $expired    = Carbon::now()->addDays(1)->format('Y-m-d H:i:s');
                    if( $type == "cod" ){
                        $expired    = null;
                    }

					$combined_order->total 	 		  = $combined_order->grand_total;
					$combined_order->unique_code 	  = $kodeunik;
					$combined_order->grand_total      = $total;
					$combined_order->expired_at   	  = $expired;
					$combined_order->url   			  = null;




					$data     = [];
					foreach( $payment as $row  ){
						if( $row["payment_type"] ==  $request->payment_option ){
							$data = $row;
						}
					}

                    $manual_payment_data = array(
                        'name'   => $request->payment_option,
                        'grand_total' => $combined_order->grand_total - $kodeunik,
                        'kodeunik' => $kodeunik,
                        'amount' => $total,
                        'trx_id' => $request->trx_id,
                        'photo'  => $request->photo,
                        'type'  => $type,
                        'data'  => $data
                    );



					$url = null;
					if( $type=="xendit" ){
						$xendit 		 = new XenditHelper();
						$xenditReturned  = $xendit->createInvoice([
							'should_send_email'    => true,
							'external_id'  		   => (String)$combined_order->id,
							'payer_email'  		   =>  auth()->user()->email,
							'description'  		   => 'Invoice Transaksi Treninet #'.$combined_order->order_number,
							'amount' 	   		   => $total,
							'payment_methods' 	   => ["BCA", "BNI", "BSI", "BRI", "MANDIRI", "PERMATA", "QRIS"],
							'success_redirect_url' => url("payment/success/".encrypt($combined_order->id)),
							'failure_redirect_url' => url("payment/failure/".encrypt($combined_order->id)),
						]);
						$url 				= $xenditReturned['invoice_url'];
					}


					$orders = Order::where("combined_order_id", $combined_order->id)->get();

					foreach ($orders as $order) {
						$order->order_number 	= $combined_order->order_number;
						$order->url 			= $url;
						$order->method_pay 		= $type;
						$order->manual_payment  = 1;
                        $order->expired_at 		= $expired;
						$order->payment_status  = $combined_order->payment_status;
						$order->manual_payment_data = json_encode($manual_payment_data);

                        if( $delivery_status ){
					    	$order->delivery_status  = $delivery_status;
                            $_order = Order::findOrFail($order->id);
                            foreach ($_order->orderDetails as $key => $orderDetail) {
                                $orderDetail->delivery_status 	= $delivery_status;
                                $orderDetail->save();
                            }
                        }
						$order->save();
					}

					$combined_order->url   	 		  		  = $url;
					$combined_order->method_pay   	 		  = $type;
					$combined_order->manual_payment_data   	  = json_encode($manual_payment_data);


                    // if( POScourier() ){
                    //     dd( $order );
                    //     dd( $combined_order );
                    // }
                    $combined_order->save();


                    flash(translate('Your order has been placed successfully. Please submit payment information from purchase history'))->success();
					DB::commit();

					$model = new EmailHelper();
					$orders = CombinedOrder::where('id', $combined_order->id)->orderBy('created_at', 'desc')->first();;
					$model->orderdata("Order Dengan Nomor Transaksi #".$orders->order_number." telah dibuat", $orders,  auth()->user()->email, null);

                    return redirect()->route('order_confirmed');
                }
            }
        } else {
            flash(translate('Select Payment Option.'))->warning();
            return back();
        }
    }

    //redirects to this method after a successfull checkout
    public function checkout_done($combined_order_id, $payment)
    {
        $combined_order = CombinedOrder::findOrFail($combined_order_id);

        foreach ($combined_order->orders as $key => $order) {
            $order = Order::findOrFail($order->id);
            $order->payment_status = 'paid';
            $order->payment_details = $payment;
            $order->save();

            calculateCommissionAffilationClubPoint($order);
        }
        Session::put('combined_order_id', $combined_order_id);
        return redirect()->route('order_confirmed');
    }

    public function get_shipping_info(Request $request)
    {
        $carts = Cart::where('user_id', Auth::user()->id)->get();
//        if (Session::has('cart') && count(Session::get('cart')) > 0) {
        if ($carts && count($carts) > 0) {
            $categories = Category::all();
            return view('frontend.shipping_info', compact('categories', 'carts'));
        }
        flash(translate('Your cart is empty'))->success();
        return back();
    }

    private $voucher;

    /**
     * Potongan ongkir: per cart item (produk pinera-basic0 tgl 4-5 Mar 2026).
     * @param array|object|null $cartItem cart item (harus punya product_id)
     * @return int|false nilai potongan (25000) atau false
     */
    private function getPotongan($cartItem = null){
        $potongan = false;
        $this->voucher = null;
        $promoDates = ['2026-03-05'];
        if (in_array(date('Y-m-d'), $promoDates) && $cartItem && !empty($cartItem['product_id'])) {
            $product = Product::where('id', $cartItem['product_id'])->first();
            if ($product && $product->slug === 'pinera-basic0') {
                $this->voucher = 'PINERA4-5MAR2026';
                $potongan = 25000;
            }
        }
        return $potongan;
    }

    /**
     * Potongan ongkir per seller (owner_id) untuk halaman delivery_info.
     * @return array [ owner_id => 25000|false ]
     */
    private function getPotonganByKey($carts){
        $promoDates = ['2026-03-05'];
        $byKey = [];
        if (!in_array(date('Y-m-d'), $promoDates)) {
            return $byKey;
        }
        $pineraProductId = Product::where('slug', 'pinera-basic0')->value('id');
        if (!$pineraProductId) {
            return $byKey;
        }
        foreach ($carts as $cart) {
            $key = $cart->owner_id;
            if (!isset($byKey[$key])) {
                $byKey[$key] = false;
            }
            if ((int) $cart->product_id === (int) $pineraProductId) {
                $byKey[$key] = 25000;
            }
        }
        return $byKey;
    }
    public function store_shipping_info(Request $request)
    {
        if ($request->address_id == null) {
            flash(translate("Please add shipping address"))->warning();
            return back();
        }

        $carts = Cart::where('user_id', Auth::user()->id)->get();
        if($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }

        if( $request->dropshipper == 1){
             if( !$request->dropshipper_name || !$request->dropshipper_phone ){
                flash(translate("Silahkan pengiriman dropshipper dengan lengkap"))->warning();
                return back();
             }
        }

        $cod    = null;
        $markup = 0;

        if( $request->cod == 1){
            // if( userJagoClosing() ){
                if( $request->markup >= 0  ){
                    $cod    = 1;
                    $markup = $request->markup;
                }
            //}
            //else{
            //    flash(translate('Status mitra belum sesuai ketentuan, Hubungi admin'))->warning();
            //    return back();
            //}
        }

        // dd( $cod );
        foreach ($carts as $key => $cartItem) {
            $cartItem->dropshipper       = $request->dropshipper;

            if( $request->dropshipper == 1){
                $cartItem->dropshipper_name  = $request->dropshipper_name;
                $cartItem->dropshipper_phone = $request->dropshipper_phone;
            }
            else{
                $cartItem->dropshipper_name  = null;
                $cartItem->dropshipper_phone = null;
            }
            $cartItem->address_id = $request->address_id;
            $cartItem->cod        = $cod ?: null;
            $cartItem->markup     = $markup   ?: 0;
            $cartItem->save();

        }

        // dd( $request->dropshipper );
        // dd(  );
        // dd( $request->sender_phone );

        $carrier_list = array();
        if(get_setting('shipping_type') == 'carrier_wise_shipping'){
            $zone = \App\Models\Country::where('id',$carts[0]['address']['country_id'])->first()->zone_id;

            $carrier_query = Carrier::query();
            $carrier_query->whereIn('id',function ($query) use ($zone) {
                $query->select('carrier_id')->from('carrier_range_prices')
                ->where('zone_id', $zone);
            })->orWhere('free_shipping', 1);
            $carrier_list = $carrier_query->get();
        }



        $price = [];
        $potonganByKey = $this->getPotonganByKey($carts);
        if( JNEcourier() ){
            $jneHelper          = new JneHelper();

            $arrOrigin 	  = $jneHelper->getSellerOrigin();
            $sellerWeight = $jneHelper->sellerWeight( $carts );
            $destination        = $jneHelper->getDestinationAdress($request->address_id);

            foreach( $sellerWeight as $key => $row  ){
                // var_export( $jneHelper->getPrice( $row['origin'], $destination->code, (int)ceil( $row['weight'] ) ) )['price'];
                // die();
                $jne = $jneHelper->getPrice( $row['origin'], $destination->code, ( $row['weight'] ), $cartItem->cod );
                $price['jne'][ $key ] = array_merge( $row, ["data"=>(isset($jne['price']))?$jne['price']:[]] );
            }
            // var_export( $price );
        }


        if( POScourier() ){
            $posHelper          = new PosHelper();

            $arrOrigin 	  = $posHelper->getSellerOrigin();
            $sellerWeight = $posHelper->sellerWeight( $carts );
            $destination  = $posHelper->getDestinationAdress($request->address_id);

            foreach( $sellerWeight as $key => $row  ){
                $pos = $posHelper->getPrice( $row['origin'], $destination, ( $row['weight'] ), ( $row['total'] ), $cartItem->cod );
                $price['pos'][ $key ] = array_merge( $row, ["data"=>$pos] );
            }
            // var_export( $price );
        }



        // dd(  $price );
        // die();



        // $ongkir             = ;

		// var_export( $destination );
		// die();



        return view('frontend.delivery_info', compact('carts','carrier_list', 'price', 'potonganByKey'));
    }



    public function store_delivery_info(Request $request)
    {
        $carts = Cart::where('user_id', Auth::user()->id)
                ->get();

        if($carts->isEmpty()) {
            flash(translate('Your cart is empty'))->warning();
            return redirect()->route('home');
        }

        $shipping_info = Address::where('id', $carts[0]['address_id'])->first();
        $total = 0;
        $tax = 0;
        $shipping = 0;
        $subtotal = 0;
        $biayalainnya = 0;


		$jneHelper  = new JneHelper();
		$posHelper  = new PosHelper();
        if ($carts && count($carts) > 0) {
			$untake = [];
            foreach ($carts as $key => $cartItem) {
                $product = Product::find($cartItem['product_id']);
                $tax += cart_product_tax($cartItem, $product,false) * $cartItem['quantity'];
                $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
                if(get_setting('shipping_type') != 'carrier_wise_shipping' || $request['shipping_type_' . $product->user_id] == 'pickup_point'){
                    if ($request['shipping_type_' . $product->user_id] == 'pickup_point') {
                        $cartItem['shipping_type'] = 'pickup_point';
                        $cartItem['pickup_point'] = $request['pickup_point_id_' . $product->user_id];
						if( !$request['pickup_point_id_' . $product->user_id] ){
							$untake[] = 1;
						}
                    } else {
                        $cartItem['shipping_type'] = 'home_delivery';
                    }

                    $potongan = $this->getPotongan($cartItem);


                    $sendpoint  = explode("|", $request['send_point_id_' . $product->user_id]);
                    // var_export( $sendpoint );
                    // die();

                        $cartItem['shipping_cost'] = 0;
                        if ($cartItem['shipping_type'] == 'home_delivery') {
                            // var_export(  $request['send_point_id_' . $product->user_id] );
                            // die();
                            $sendpoint  = explode("|", $request['send_point_id_' . $product->user_id]);
                            if( isset( $sendpoint[1] ) ){

                                if( $sendpoint[2] == "jne" ){
                                    $seller 	= 	[
                                        'seller_id' 	=> $cartItem['owner_id'],
                                        'shipping_code' => $sendpoint[1]
                                    ];
                                    $ongkir = $originalOngkir =  $jneHelper->getShippingCost($carts, $key, "", $seller, $carts[0]['address_id']);
                                    $cartItem['shipping_type'] = 'home_delivery';
                                    $cartItem['pickup_point'] = 0;
                                    $cartItem['biaya_layanan'] = 0;
                                    $cartItem['shipping_cost'] = (($potongan)?( ($ongkir[0] - $potongan) < 0  ? 0 : ($ongkir[0] - $potongan) ):$ongkir[0]);
                                    // if( $cartItem['cod'] ){
                                    //     $cartItem['shipping_cost'] = $cartItem['shipping_cost'] ;
                                    //     $cartItem['biaya_layanan'] = round( ( (Float)$cartItem['price'] + (Float)$cartItem['markup']  + (Float)$originalOngkir[0] ) * ( 2 / 100 )) + ( $cartItem['shipping_cost'] * ( 1.2  / 100 )) +  ( $cartItem['shipping_cost']  * ( 1.2  / 100 ) ) + ( $cartItem['shipping_cost'] * (20/100) ) ;
                                    // }

                                    $is_asuransi = checkAsuransi( $cartItem['cod'], $request->asuransi);
                                    $sumHargaMarkupOngkir      = ((Float)$cartItem['price'] * (Float)$cartItem['quantity']) + (Float) $cartItem['shipping_cost'] +  (Float) $cartItem['markup'];
                                    $sumHargaMarkupOngkir2      = ((Float)$cartItem['price'] * (Float)$cartItem['quantity']) + (Float) $cartItem['markup'];
                                    // dd(  $sumHargaMarkupOngkir2 );
                                    $insurance                 = ($is_asuransi)?roundUpToHundreds( (0.24/100)*$sumHargaMarkupOngkir2 ):0;
                                    $admin                     = ( (2/100)*( ($sumHargaMarkupOngkir+$insurance) ) );
                                    if( $cartItem['cod'] == 1 ){
                                        $cartItem['biaya_layanan'] = $admin;
                                        $cartItem['asuransi'] = $insurance;
                                        $cartItem['is_asuransi'] = $is_asuransi;
                                    }
                                    else{
                                        $cartItem['biaya_layanan'] = 0;
                                        $cartItem['asuransi'] = $insurance;
                                        $cartItem['is_asuransi'] = $is_asuransi;
                                    }
                                    // var_export( $ongkir );
                                    // var_export( $cartItem['cod'] );
                                    // var_export( $cartItem );
                                    // die();
                                    if( $this->voucher ){
                                        $cartItem['original_ongkir'] = (float)$ongkir[0];
                                        $cartItem['potongan_ongkir'] = (float)$potongan;
                                        $cartItem['voucher']         = $this->voucher;
                                    }

                                    $cartItem['origin_code'] = $ongkir[1];
                                    $cartItem['destination_code'] = $ongkir[2];
                                    $cartItem['service'] = $ongkir[3];
                                    if( !$request['send_point_id_' . $product->user_id] ){
                                        $untake[] = 1;
                                    }
                                }
                                else if( $sendpoint[2] == "pos" ){
                                    $precision = -2; // Jumlah digit desimal yang diinginkan
                                    $seller 	= 	[
                                        'seller_id' 	=> $cartItem['owner_id'],
                                        'shipping_code' => $sendpoint[1]
                                    ];
                                    $ongkir = $originalOngkir =  $posHelper->getShippingCost($carts, $key, "", $seller, $carts[0]['address_id']);

                                    if( date("Y-m-d") == "2025-08-16" || date("Y-m-d") == "2025-08-17" || date("Y-m-d") == "2025-08-18"  ){
                                        $potongan  = $ongkir[0];
                                    }
                                    // dd( $ongkir[0] );
                                    $cartItem['shipping_type'] = 'home_delivery';
                                    $cartItem['pickup_point'] = 0;
                                    $cartItem['biaya_layanan'] = 0;
                                    $cartItem['shipping_cost'] = (($potongan)?( ($ongkir[0] - $potongan) < 0  ? 0 : ($ongkir[0] - $potongan) ):$ongkir[0]);
                                    // if( $cartItem['cod'] ){
                                    //     $biayaAndOngkir            =  $cartItem['shipping_cost'] + $cartItem['shipping_cost'] ;
                                        // $cartItem['biaya_layanan'] = ( $cartItem['shipping_cost'] * (0.24 / 100) ) +  ( $ongkir[4] * (2 / 100) )  ;
                                    // }

                                    $is_asuransi = checkAsuransi( $cartItem['cod'], $request->asuransi);
                                    $sumHargaMarkupOngkir      = ((Float)$cartItem['price'] * (Float)$cartItem['quantity']) + (Float) $cartItem['shipping_cost'] +  (Float) $cartItem['markup'];
                                    $sumHargaMarkupOngkir2      = ((Float)$cartItem['price'] * (Float)$cartItem['quantity']) + (Float) $cartItem['markup'];
                                    // dd(  $sumHargaMarkupOngkir2 );
                                    $insurance                 = ($is_asuransi)?roundUpToHundreds( (0.24/100)*$sumHargaMarkupOngkir2 ):0;
                                    $admin                     = ( (2/100)*( ($sumHargaMarkupOngkir+$insurance) ) );
                                    if( $cartItem['cod'] == 1 ){
                                        $cartItem['biaya_layanan'] = $admin;
                                        $cartItem['asuransi'] = $insurance;
                                        $cartItem['is_asuransi'] = $is_asuransi;
                                    }
                                    else{
                                        $cartItem['biaya_layanan'] = 0;
                                        $cartItem['asuransi'] = $insurance;
                                        $cartItem['is_asuransi'] = $is_asuransi;
                                    }

                                    if( $this->voucher ){
                                        $cartItem['original_ongkir'] = (float)$ongkir[0];
                                        $cartItem['potongan_ongkir'] = (float)$potongan;
                                        $cartItem['voucher']         = $this->voucher;
                                    }

                                    $cartItem['origin_code'] = $ongkir[1];
                                    $cartItem['destination_code'] = $ongkir[2];
                                    $cartItem['service'] = $ongkir[3];
                                    $cartItem['service_data'] = json_encode( $ongkir[5] );

                                    if( !$request['send_point_id_' . $product->user_id] ){
                                        $untake[] = 1;
                                    }
                                }
                                else{
                                    $untake[] = 1;
                                }
                            }
                            else{
                                $untake[] = 1;
                            }
                            // $cartItem['cod']        = (int)$request['cod'];
                            // if( !userJagoClosing() ){
                            //     $cartItem['cod']        = 0;
                            // }
                        }

                }
                else{
                    $cartItem['shipping_type'] = 'carrier';
                    $cartItem['carrier_id'] = $request['carrier_id_' . $product->user_id];
                    $cartItem['shipping_cost'] = $originalOngkir = getShippingCost($carts, $key, $cartItem['carrier_id']);
                    // $cartItem['cod']        = 0;
                    if( $cartItem['cod'] ){
                        $cartItem['shipping_cost'] = $cartItem['shipping_cost'] ;
                        $cartItem['biaya_layanan'] = round( ( $cartItem['price'] + $cartItem['markup']  + $originalOngkir ) * ( 2 / 100 )) + ( $cartItem['shipping_cost'] ) * ( 1.2  / 100 )  +  ( $cartItem['shipping_cost']  * ( 1.2  / 100 ) ) +  ( $cartItem['shipping_cost'] * (20/100) );
                    }
                }

                $shipping += $cartItem['shipping_cost'];
                $cartItem->save();
                // if(in_array( Auth::user()->id, [3862, 1389] )){
                //     if( !$cartItem->promo_apply ){
                //         $cartItem->promo_apply = 1;
                //         if( $cartItem->is_member ){
                //             $cartItem->discount = $cartItem->discount + round( $cartItem['shipping_cost']  / count($carts) );
                //             $cartItem->discount_member = $cartItem->discount_member + round( $cartItem['shipping_cost']  / count($carts) );
                //             $cartItem->save();
                //         }else{
                //             $cartItem->discount = $cartItem->discount + round( $cartItem['shipping_cost']  / count($carts) );
                //             // $cartItem->discount_member = $cartItem->discount_member + round( $cartItem['shipping_cost']  / count($carts) );
                //             $cartItem->save();
                //         }
                //     }
                // }
            }
			if( count( $untake ) ){
				flash(translate('Bagian pengiriman wajib di isi seluruhnya.'))->warning();
				return redirect()->route('checkout.shipping_info');
			}
            $total = $subtotal + $tax + $shipping;

            return view('frontend.payment_select', compact('carts', 'shipping_info', 'total'));

        } else {
            flash(translate('Your Cart was empty'))->warning();
            return redirect()->route('home');
        }
    }

    public function apply_coupon_code(Request $request)
    {
        $coupon = Coupon::where('code', $request->code)->first();
        $response_message = array();

        if ($coupon != null) {
            if (strtotime(date('d-m-Y')) >= $coupon->start_date && strtotime(date('d-m-Y')) <= $coupon->end_date) {
                if (CouponUsage::where('user_id', Auth::user()->id)->where('coupon_id', $coupon->id)->first() == null) {
                    $coupon_details = json_decode($coupon->details);

                    $carts = Cart::where('user_id', Auth::user()->id)
                                    ->where('owner_id', $coupon->user_id)
                                    ->get();

                    $coupon_discount = 0;

                    if ($coupon->type == 'cart_base') {
                        $subtotal = 0;
                        $tax = 0;
                        $shipping = 0;
                        foreach ($carts as $key => $cartItem) {
                            $product = Product::find($cartItem['product_id']);
                            $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
                            $tax += cart_product_tax($cartItem, $product,false) * $cartItem['quantity'];
                            $shipping += $cartItem['shipping_cost'];
                        }
                        $sum = $subtotal + $tax + $shipping;
                        if ($sum >= $coupon_details->min_buy) {
                            if ($coupon->discount_type == 'percent') {
                                $coupon_discount = ($sum * $coupon->discount) / 100;
                                if ($coupon_discount > $coupon_details->max_discount) {
                                    $coupon_discount = $coupon_details->max_discount;
                                }
                            } elseif ($coupon->discount_type == 'amount') {
                                $coupon_discount = $coupon->discount;
                            }

                        }
                    } elseif ($coupon->type == 'product_base') {
                        foreach ($carts as $key => $cartItem) {
                            $product = Product::find($cartItem['product_id']);
                            foreach ($coupon_details as $key => $coupon_detail) {
                                if ($coupon_detail->product_id == $cartItem['product_id']) {
                                    if ($coupon->discount_type == 'percent') {
                                        $coupon_discount += (cart_product_price($cartItem, $product, false, false) * $coupon->discount / 100) * $cartItem['quantity'];
                                    } elseif ($coupon->discount_type == 'amount') {
                                        $coupon_discount += $coupon->discount * $cartItem['quantity'];
                                    }
                                }
                            }
                        }
                    }

                    if($coupon_discount > 0){
                        Cart::where('user_id', Auth::user()->id)
                            ->where('owner_id', $coupon->user_id)
                            ->update(
                                [
                                    'discount' => $coupon_discount / count($carts),
                                    'coupon_code' => $request->code,
                                    'coupon_applied' => 1
                                ]
                            );
                        $response_message['response'] = 'success';
                        $response_message['message'] = translate('Coupon has been applied');
                    }
                    else{
                        $response_message['response'] = 'warning';
                        $response_message['message'] = translate('This coupon is not applicable to your cart products!');
                    }

                } else {
                    $response_message['response'] = 'warning';
                    $response_message['message'] = translate('You already used this coupon!');
                }
            } else {
                $response_message['response'] = 'warning';
                $response_message['message'] = translate('Coupon expired!');
            }
        } else {
            $response_message['response'] = 'danger';
            $response_message['message'] = translate('Invalid coupon!');
        }

        $carts = Cart::where('user_id', Auth::user()->id)
                ->get();
        $shipping_info = Address::where('id', $carts[0]['address_id'])->first();

        $returnHTML = view('frontend.partials.cart_summary', compact('coupon', 'carts', 'shipping_info'))->render();
        return response()->json(array('response_message' => $response_message, 'html'=>$returnHTML));
    }

    public function remove_coupon_code(Request $request)
    {
        Cart::where('user_id', Auth::user()->id)
                ->update(
                        [
                            'discount' => 0.00,
                            'coupon_code' => '',
                            'coupon_applied' => 0
                        ]
        );

        $coupon = Coupon::where('code', $request->code)->first();
        $carts = Cart::where('user_id', Auth::user()->id)
                ->get();

        $shipping_info = Address::where('id', $carts[0]['address_id'])->first();

        return view('frontend.partials.cart_summary', compact('coupon', 'carts', 'shipping_info'));
    }

    public function apply_club_point(Request $request) {
        if (addon_is_activated('club_point')){

            $point = $request->point;

            if(Auth::user()->point_balance >= $point) {
                $request->session()->put('club_point', $point);
                flash(translate('Point has been redeemed'))->success();
            }
            else {
                flash(translate('Invalid point!'))->warning();
            }
        }
        return back();
    }

    public function remove_club_point(Request $request) {
        $request->session()->forget('club_point');
        return back();
    }

    public function order_confirmed()
    {
        $combined_order = CombinedOrder::findOrFail(Session::get('combined_order_id'));
            
        Cart::where('user_id', $combined_order->user_id)
                ->delete();

        //Session::forget('club_point');
        //Session::forget('combined_order_id');

        foreach($combined_order->orders as $order){
            NotificationUtility::sendOrderPlacedNotification($order);
        }

        return view('frontend.order_confirmed', compact('combined_order'));
    }

    public function order_confirmed2( $id )
    {
        $combined_order = CombinedOrder::findOrFail(decrypt($id));

        // Cart::where('user_id', $combined_order->user_id)
                // ->delete();

        //Session::forget('club_point');
        //Session::forget('combined_order_id');

        // foreach($combined_order->orders as $order){
            // NotificationUtility::sendOrderPlacedNotification($order);
        // }

        return view('frontend.order_confirmed', compact('combined_order'));
    }


    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function findkecamatan(Request $request)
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
            $data_tags[] = ['id' => $data->id, 'text' => $data->kodepos .", ".$data->kelurahan .", ".$data->name .", ".  $data->kabupaten ." ". $data->city.", ".  $data->province];
        }

        return \Response::json($data_tags);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function findbank(Request $request)
    {
        $term = trim($request->q);

        $model = Bank::where('id', '!=',  null);
        if ($term != "" || $term != null) {
            //  $model->where('city', 'like', '' . $term . '%');
             $model->where('name', 'like', '' . $term . '%');
            //  $model->orWhere('province', 'like', '' . $term . '%');
        }
        $datas = $model->limit(100)->get();

        $data_tags = [];
        foreach ($datas as $data) {
            $data_tags[] = ['id' => $data->name, 'text' => $data->name ];
        }

        return \Response::json($data_tags);
    }
    public function findrekening(Request $request)
    {
        $term = trim($request->q);

        $model = UserRekening::where('user_id', '=',  Auth::user()->id);
        if ($term != "" || $term != null) {
            //  $model->where('city', 'like', '' . $term . '%');
             $model->where('rekening', 'like', '' . $term . '%');
             $model->where('bank', 'like', '' . $term . '%');
             $model->where('atasnama', 'like', '' . $term . '%');
            //  $model->orWhere('province', 'like', '' . $term . '%');
        }
        $datas = $model->limit(100)->get();

        $data_tags = [];
        foreach ($datas as $data) {
            $data_tags[] = ['id' => $data->id, 'text' => "Bank: ".$data->bank."| Rekening: ".$data->rekening." | Atas Nama: ".  $data->atasnama."", 'data' => [
                'rekening' =>    $data->rekening,
                'bank' =>    $data->bank,
                'atasnama' =>    $data->atasnama
            ]
            ];
        }

        return \Response::json($data_tags);
    }

    public function findservices(Request $request){
		$helper = new RajaongkirHelper();

		$response = $helper->getCost( trim($request->district_penerima), trim($request->district_pengirim), trim($request->weight), trim($request->courier) );
		if( $response !== false ){
			\Session::put('dataongkir', json_encode($response));
			return \Response::json( $response );
		}
		return \Response::json([
			"success"=>false,
			"message"=>"Ongkir tidak ditemukan"
		]);
    }

}
