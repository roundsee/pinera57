<?php
namespace App\Helpers;

use App\{
    Models\EmailTemplate,
    Models\Setting
};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Log, DB;
use App\Models\JneDestination;
use App\Models\Cart;
use App\Models\Shop;
use App\Models\Address;
use App\Models\District;
use App\Models\Product;
use App\Helpers\MainHelper;
use Cache;


class PosHelper{

	// Declare -----------------------------
	protected $devmode  = true;
	protected $username;
	protected $api_key;
	protected $url;
	protected $endpoint;
	protected $token;
	protected $usePosV2 = false;
	protected array $posV2Emails = [];
	protected string $logSuffix = '';
	protected bool $useProxy = false;
	protected string $proxyEndpoint = '';
	protected string $proxyToken = '';

	public function curl( $url, $method = 'get', $data = '', $header = array(), $keep = true ){
		global $ch, $curl_cookie_file;
		$res = array();
		if ( false == $ch ){
		  $ch = curl_init();
		}

		if( $this->token ){
			$_header = array(
				'Content-Type: application/json',
				'Authorization: Bearer  '.$this->token.'',
				'X-POS-USER: '.$this->xposuser.'',
				'X-POS-PASSWORD: '.$this->xpospassword.'',
				);

			// echo "H: ".var_export($this->endpoint.$url, true);
			// echo PHP_EOL;
			// echo "RQ: ".var_export($data, true);
			// echo PHP_EOL;
			// dd( $_header );
			$helper  = new MainHelper();
			$helper->wlog( "00000", " HEAD: ".var_export( $_header, true ) , "pos_awb" );
		}
		else{
			$_header = array(
				'Authorization: Basic '.base64_encode($this->consumer.":".$this->secret).'',
				);
			$helper  = new MainHelper();
			$helper->wlog( "00000", " HEAD: ".var_export( $_header, true ) , "pos_token" );
			$helper->wlog( "00000", " URL: ".$this->endpoint.$url , "pos_token" );
		}

		if (!empty($header)) {
			$header = array_merge($header, $_header);
		} else {
			$header = $_header;
		}
		$upstreamHeader = $header;

		$targetUrl = $this->endpoint . ltrim((string) $url, '/');
		$requestUrl = $targetUrl;
		$method = strtolower((string) $method);

		if ($this->useProxy && $this->proxyEndpoint !== '') {
			$requestUrl = $this->proxyEndpoint;
			$proxyHeaders = [
				'Content-Type: application/json',
				'Accept: application/json',
			];
			if ($this->proxyToken !== '') {
				$proxyHeaders[] = 'X-Proxy-Token: ' . $this->proxyToken;
			}
			$header = $proxyHeaders;
		}

		curl_setopt($ch, CURLOPT_URL, $requestUrl);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
		curl_setopt($ch, CURLOPT_TIMEOUT, 400);
		curl_setopt($ch, CURLOPT_HEADER, false);
		curl_setopt($ch, CURLOPT_ENCODING, '');
		curl_setopt($ch, CURLOPT_VERBOSE, false);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_MAXREDIRS, 1);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 6.1; WOW64; rv:37.0) Gecko/20100101 Firefox/37.0');
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
		// var_export( $header );
		// die();

		if ($this->useProxy && $this->proxyEndpoint !== '') {
			$proxyPayload = [
				'target_url' => $targetUrl,
				'method' => strtoupper($method),
				'headers' => $upstreamHeader,
				'payload' => is_array($data) ? $data : [],
			];

			if (is_string($data) && $data !== '') {
				$proxyPayload['raw_body'] = $data;
			}

			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($proxyPayload));
		}
		elseif ( $method !== 'get' AND '' != $data ){
			if( $this->token ){
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode( $data ));
			}
			else{
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query( $data ));
			}
		}

		if ( strpos($requestUrl, 'https://') !== false ){
		  //curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		  curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
		}

		if ( $curl_cookie_file ){
		  curl_setopt($ch, CURLOPT_COOKIEJAR, $curl_cookie_file);
		  curl_setopt($ch, CURLOPT_COOKIEFILE, $curl_cookie_file);
		}

		$ce = curl_exec($ch);
		if ( false === $ce ){
		  $res = array(
			'eno' => curl_errno($ch),
			'emsg' => curl_error($ch),
			);
		}
		else{
		  $res = array(
			'code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
			'body' => $ce,
			);
		}

		if ( false != $keep ){
		  curl_close($ch);
		  $ch = false;
		}

		return $res;
	  }


	public function __construct(){
		$config = (array) config('services.pos.v1', []);

		$this->posV2Emails = array_map('strtolower', (array) config('services.pos.v2_emails', []));
		$userEmail = null;

		if (app()->bound('auth') && Auth::check()) {
			$userEmail = strtolower((string) Auth::user()->email);
		}

		if ($userEmail && in_array($userEmail, $this->posV2Emails, true)) {
			$v2Config = array_filter((array) config('services.pos.v2', []), function ($value) {
				return !is_null($value) && $value !== '';
			});
			if (!empty($v2Config)) {
				$config = array_merge($config, $v2Config);
				$this->usePosV2 = true;
			}
		}
		$this->logSuffix = $this->usePosV2 ? '_v2' : '';

		$this->endpoint   = rtrim($config['endpoint'] ?? "https://api.posindonesia.co.id:8245/", '/') . '/';
		$this->userid 	  = $config['user_id'] ?? "224";
		$this->customerid = $config['customer_id'] ?? "DAGTRENINET03401A";
		$this->memberid   = $config['member_id'] ?? "DAGTRENINET03401A";
		$this->customertype  = $config['customer_type'] ?? "4";
		$this->xposuser      = $config['xpos_user'] ?? "pTTreninet";
		$this->xpospassword  = $config['xpos_password'] ?? "PtTr3n1net";
		$this->consumer  	   = $config['consumer'] ?? "15Q8jzptGLYssZTuNPIpFoyEQyUa";
		$this->secret    	   = $config['secret'] ?? "Jjt2y8YhkpkbLRvnVpFWjrcHV_Ma";

		$proxyConfig = (array) config('services.pos.proxy', []);
		$this->proxyEndpoint = rtrim((string) ($proxyConfig['endpoint'] ?? ''), '/');
		$this->proxyToken = (string) ($proxyConfig['token'] ?? '');
		$this->useProxy = (bool) ($proxyConfig['enabled'] ?? false) && $this->proxyEndpoint !== '';
	}

	public function getUserID(){
		return $this->userid;
	}
	public function getCustomerID(){
		return $this->customerid;
	}
	public function getMemberID(){
		return $this->memberid;
	}

	public function getToken(){
		try {
			$this->token = null;
			$tokenPath = $this->usePosV2 ? 'oauth2/token' : 'token';
			$additionalHeader = [];
			if ($this->usePosV2) {
				$additionalHeader = [
					'Content-Type: application/x-www-form-urlencoded',
					'Accept: application/json',
				];
			}

			$response = $this->curl($tokenPath, "post", [
				"grant_type" => 'client_credentials'
			], $additionalHeader);

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$helper->wlog( $trxID, " RES: ".var_export( $response, true ) , "pos_token".$this->logSuffix );

			$body = json_decode($response['body'], true);
			$this->token = $body['access_token'] ?? null;
			return $this->token;
		} catch (Exception $e) {
			dd( "Tidak Mendapatkan Access Token" );
		}
	}
	public function getOffice( $zipcode ){
		$this->getToken();
		try {
			$request = [
				"receiverzipcode" => $zipcode
			];

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "pos_zip_code" );

			$response = $this->curl("utilitas/1.0.1/getOffice", "post", $request);

			$body = json_decode($response['body'], true);
			return isset( $body['response'] ) ? $body['response'] : false  ;
		} catch (Exception $e) {
			return false;
		}
	}
	public function getFee( $array ){
		$this->getToken();
		try {
			$request = $array;

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$feeEndpoint = $this->usePosV2 ? 'UtilityNew/1.0.1/getFee' : 'utility/1.0.0/getFee';
			$helper->wlog( $trxID, $this->endpoint.$feeEndpoint, "pos_fee".$this->logSuffix );
			$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "pos_fee".$this->logSuffix );

			$feeHeaders = [];
			if ($this->usePosV2) {
				$feeHeaders = [
					'Content-Type: application/json',
					'Accept: application/json',
				];
			}

			$response = $this->curl($feeEndpoint, "post", $request, $feeHeaders);

			$body = json_decode($response['body'], true);
			$helper->wlog( $trxID, " RES: ".var_export( $body, true ) , "pos_fee".$this->logSuffix );

			if (!$body) {
				return false;
			}

			$data = $body['response']['data'] ?? $body['data'] ?? null;
			if (!is_array($data)) {
				return false;
			}
			if (isset($data['serviceCode'])) {
				$data = [$data];
			} elseif ($this->isAssoc($data)) {
				$data = array_values($data);
			}

			$normalized = [];
			foreach ($data as $row) {
				if (!is_array($row)) {
					continue;
				}

				$normalized[] = [
					'serviceCode' => $row['serviceCode'] ?? $row['service_code'] ?? null,
					'serviceName' => $row['serviceName'] ?? $row['service_name'] ?? null,
					'fee' => $row['fee'] ?? 0,
					'feeTax' => $row['feeTax'] ?? 0,
					'insurance' => $row['insurance'] ?? 0,
					'insuranceTax' => $row['insuranceTax'] ?? 0,
					'totalFee' => $row['totalFee'] ?? ($row['fee'] ?? 0),
					'notes' => $row['notes'] ?? ($row['notes_desc'] ?? ''),
					'estimation' => $row['estimation'] ?? ($row['estimation_desc'] ?? ''),
					'penyesuaian' => $row['penyesuaian'] ?? 0,
					'penyesuaianpersentase' => $row['penyesuaianpersentase'] ?? 0,
					'discount' => $row['discount'] ?? 0,
				];
			}

			return $normalized;
		} catch (Exception $e) {
			return false;
		}
	}
	public function getAwb( $array ){
		$this->getToken();
		try {
			$request = $array;

			if ($this->usePosV2) {
				$request['userid'] = (int)($request['userid'] ?? $this->getUserID());
				$request['memberid'] = (string)($request['memberid'] ?? $this->getMemberID());
				$request['orderid'] = (string)($request['orderid'] ?? '');
				$request['hscode'] = (string)($request['hscode'] ?? '000000');
				$request['origincountry'] = (string)($request['origincountry'] ?? 'Indonesia');
				$request['description'] = (string)($request['description'] ?? ($request['itemproperties']['itemdesc'] ?? ''));
				$request['quantity'] = (string)($request['quantity'] ?? ($request['itemproperties']['quantity'] ?? 1));
				$request['value'] = (string)($request['value'] ?? ($request['itemproperties']['valuegoods'] ?? 0));
				$request['packing'] = (string)($request['packing'] ?? '0');
				$request['genva'] = (string)($request['genva'] ?? '0');
			}

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$helper->wlog( $trxID, $this->endpoint."webhook/1.0/AddPostingDoc" , "pos_awb".$this->logSuffix );
			$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "pos_awb".$this->logSuffix );

			$awbHeaders = [];
			if ($this->usePosV2) {
				$awbHeaders = [
					'Content-Type: application/json',
					'Accept: application/json',
				];
			}

			$response = $this->curl("webhook/1.0/AddPostingDoc", "post", $request, $awbHeaders);
			$helper->wlog( $trxID, " RES: ".var_export( $response, true ) , "pos_awb".$this->logSuffix );

			$body = json_decode($response['body'], true);
			return isset( $body ) ? $body: false  ;
		} catch (Exception $e) {
			return false;
		}
	}
	public function cancelPosting( $corporateemail, $transref, $keterangan  ){
		$this->getToken();
		try {
			$request = [
				"corporateemail" => $corporateemail,
				"transref" => $transref,
				"keterangan" => $keterangan
			];

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$helper->wlog( $trxID, $this->endpoint."webhook/1.0/CancelAddpostingDocAndPickup" , "pos_cancel" );
			$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "pos_cancel" );

			$response = $this->curl("webhook/1.0/CancelAddpostingDocAndPickup", "post", $request);
			$helper->wlog( $trxID, " RES: ".var_export( $response, true ) , "pos_cancel" );

			$body = json_decode($response['body'], true);
			return isset( $body ) ? $body: false  ;
		} catch (Exception $e) {
			return false;
		}
	}


	public function getTracking( $resi ){
		$this->getToken();
		try {
			// Hilangkan whitespace unicode (mis. NBSP dari copy-paste) di awal/akhir resi
			$resi = preg_replace('/^\p{Z}+|\p{Z}+$/u', '', (string) $resi);
			$resi = str_replace("POS ", "", $resi);

			$trxID	 = date("YmdHis");
			$helper  = new MainHelper();
			$helper->wlog( $trxID, $this->endpoint."utility/1.0.0/all/tracking/".$resi."" , "pos_tracking" );
			$helper->wlog( $trxID, " REQ: ".var_export( $resi, true ) , "pos_tracking" );

			$response = $this->curl("utility/1.0.0/all/tracking/".$resi."");
			// echo "TRACKING: ". var_export( $response, true );
			if( isset($response['body']) ){
				$body = json_decode($response['body'], true);
				$helper->wlog( $trxID, " RES: ".var_export( $body, true ) , "pos_tracking" );
				return isset( $body ) ? $body: false  ;
			}
			return false;
		} catch (Exception $e) {
			return false;
		}
	}

	public function getOrigin(){
		$request = [
			"username" => $this->username,
			"api_key"   => $this->api_key,
		];

		$trxID = Yii::$app->Extra->bikinnextID();
		Yii::$app->Extra->wLog($trxID, "REQ: ".var_export( $request, true ), "jne_origin");

		$response = Yii::$app->Extra->curl(	$this->url."/insert/getorigin", "post", http_build_query( $request ), [
			'Accept: application/json',
			'Content-Type: application/x-www-form-urlencoded',
		]);
		Yii::$app->Extra->wLog($trxID, "RES: ".var_export( $response, true ), "jne_origin");


		if( $response['code'] == 200 ){
			return json_decode( $response['body'], true );
		}
		return false;
	}
	public function getDestination(){
		$request = [
			"username" => $this->username,
			"api_key"   => $this->api_key,
		];

		$trxID = Yii::$app->Extra->bikinnextID();
		Yii::$app->Extra->wLog($trxID, "REQ: ".var_export( $request, true ), "jne_destination");

		$response = Yii::$app->Extra->curl(	$this->url."/insert/getdestination", "post", http_build_query( $request ), [
			'Accept: application/json',
			'Content-Type: application/x-www-form-urlencoded',
		]);
		Yii::$app->Extra->wLog($trxID, "RES: ".var_export( $response, true ), "jne_destination");

		if( $response['code'] == 200 ){
			return json_decode( $response['body'], true );
		}
		return false;
	}
	public function getPrice( $from, $thru, $weight, $total, $cod = 0 ){
		$fee = $this->getFee([
            "customerid" => $this->customerid,
            "desttypeid" => "1",
            "itemtypeid" => "1",
            "shipperzipcode" => $from[2],
            "receiverzipcode" => $thru[2],
            "weight" => round($weight * 1000),
            "length" => 22,
            "width" => 12,
            "height" => 10,
            "diameter" => 0,
            "valuegoods" => $total,
        ]);

		if (!$fee) {
			return [];
		}

		$array = [];
		if( !isset($fee[0]) ){
			$x		= [];
			$x[0]   = $fee;
			// var_export( $x );
			// die();
			$fee = $x;
		}

		// dd( $fee );
		foreach( $fee as $key => $row ){
			// if( !in_array( $row['serviceCode'], ["240", "447"] ) ){
			// 	continue;
			// }
			if( $row["totalFee"] ){
				$array[] = [
					'service_code' => $row["serviceCode"],
					'service_display' => $row["serviceName"],
					'price' => roundToNearestHundred( $row["totalFee"] ),
					'fee' => $row["fee"],
					'feeTax' => $row["feeTax"],
					'insurance' => $row["insurance"],
					'insuranceTax' => $row["insuranceTax"],
					'notes' => $row["notes"],
					'origin_name' => "",
					'destination_name' => "",
					"goods_type"=>  "Document/Paket",
					"currency"=>  "IDR",
					"etd_from"=>  "",
					"etd_thru"=>  "",
					"times"=>  "D",
				];
			}
		}

		return $array;
	}
	public function getPriceApp( $from, $thru, $weight, $total, $cod = 0 ){
		$fee = $this->getFee([
            "customerid" => $this->customerid,
            "desttypeid" => "1",
            "itemtypeid" => "1",
            "shipperzipcode" => $from[2],
            "receiverzipcode" => $thru[2],
            "weight" => $weight * 1000,
            "length" => 22,
            "width" => 12,
            "height" => 10,
            "diameter" => 0,
            "valuegoods" => $total,
        ]);

		$array = [];
		if( !isset($fee[0]) ){
			$x		= [];
			$x[0]   = $fee;
			// var_export( $x );
			// die();
			$fee = $x;
		}

		// dd( $fee );
		foreach( $fee as $key => $row ){
			// if( !in_array( $row['serviceCode'], ["240", "447"] ) ){
			// 	continue;
			// }
			// var_export( $row );
			// die();
			if( $row["totalFee"] ){
				$array[] = [
					'origin_name' => "",
					'destination_name' => "",
					'service_code' => (String)$row["serviceCode"],
					'service_display' => $row["serviceName"],
					"goods_type"=> "Document/Paket",
					"currency"=> "IDR",
					'price' => (String)roundToNearestHundred( $row["totalFee"] ),
					"etd_from"=> "",
					"etd_thru"=> "",
					"times"=> "D"
				];
			}
		}

		return $array;
	}

	public function parseCourierOutput( $array ){
		$out = [];
		foreach( $array as $row ){
			$out[] = $row;
		}
		return $out;
	}

	public function getAirwaybill( $json ){

		$json['OLSHOP_RECEIVER_ADDR1'] = str_replace("\r", " ",str_replace("\n", " ",strip_tags( trim(str_replace("Provinsi", "", strip_tags( $json['OLSHOP_RECEIVER_ADDR1'] ) )))));
		$request = array_merge([
			"username" => $this->username,
			"api_key"   => $this->api_key,
		], $json);
		// var_export( $response );
		// die();
		$trxID = date("YmdHis");
		// Yii::$app->Extra->wLog($trxID, "HOST: ".$this->url."/tracing/api/generatecnote", "jne_airwaybill");
		// Yii::$app->Extra->wLog($trxID, "REQ: ".var_export( $request, true ), "jne_airwaybill");


		$helper  = new MainHelper();
		$trxID	 = date("YmdHis");
		$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "getJneAirwaybill" );

		$response = $this->curl(	$this->url."/tracing/api/generatecnote", "post", http_build_query( $request ), [
			'Content-Type: application/x-www-form-urlencoded',
		]);
		$helper->wlog( $trxID, " REQ: ".var_export( $response, true ) , "getJneAirwaybill" );

		if( $response['code'] == 200 ){
			return json_decode( $response['body'], true );
		}
		return $response['body'];
	}




	public function search( $kecamatan, $kabupaten, $kota ){
		// echo $kecamatan.', '.$kabupaten.', '.$kota;
		// die();
		if( $kecamatan == "Nubatukan" ){
			$search = JneDestination::where("code", "=",  "KOE21805")->first();
			// dd( $search );
			if( $search ){
				return $search;
			}
		}
		if( $kota == "Wajo" ){
			$kota = "sengkang";
		}
		if( $kecamatan.', '.$kabupaten.', '.$kota == "Kebayoran Baru, Kota, Jakarta Selatan" ){
			$search = JneDestination::where("code", "=",  "CGK10202")->first();
			if( $search ){
				return $search;
			}
		}

		if( $kecamatan.', '.$kabupaten.', '.$kota == "Mampang Prapatan, Kota, Jakarta Selatan" ){
			$search = JneDestination::where("code", "=",  "CGK10204")->first();
			if( $search ){
				return $search;
			}
		}

		if( $kecamatan.', '.$kabupaten.', '.$kota == "Tidore Utara, Kota, Tidore Kepulauan" ){
			$search = JneDestination::where("code", "=",  "TTE20804")->first();
			if( $search ){
				return $search;
			}
		}

		if( $kecamatan.', '.$kabupaten.', '.$kota == "Lembang, Kabupaten, Bandung Barat" ){
			$search = JneDestination::where("code", "=",  "BDO21001")->first();
			if( $search ){
				return $search;
			}
		}


		if( strtolower( $kabupaten ) == "kabupaten" ){
			$search = JneDestination::where("city_name", "=",  strtoupper( $kecamatan.",".$kota ))->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","=",  strtoupper( $kota.",".$kecamatan ))->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","=",  strtoupper( $kecamatan.",Kab.".$kota))->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","SOUNDS LIKE",  $kecamatan.",Kab.".$kota)->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","SOUNDS LIKE",  strtoupper( $kecamatan.",".$kota ))->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","LIKE",  "".$kecamatan.",%")->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","SOUNDS LIKE",  $kota.",Kab.".$kota)->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","SOUNDS LIKE",  $kota.",".$kota)->first();
			if( $search ){
				return $search;
			}
			$search = JneDestination::where("city_name","LIKE",  "%".$kecamatan."%")->first();
			if( $search ){
				return $search;
			}
		}
		else{
			$search = JneDestination::where("city_name","SOUNDS LIKE",  $kecamatan.",".$kota)->first();
			if( $search ){
				return $search;
			}
		}
		$search = JneDestination::where("city_name","SOUNDS LIKE",  $kecamatan)->first();
		if( $search ){
			return $search;
		}
		$search = JneDestination::where("city_name","SOUNDS LIKE",  $kota.",".$kecamatan)->first();
		if( $search ){
			return $search;
		}
		$search = JneDestination::where("city_name","SOUNDS LIKE",  $kecamatan.",".$kota)->first();
		if( $search ){
			return $search;
		}
		return false;
	}




	public function scrapJNEcekResiPaket( $resi ){
		$curl = curl_init();

		curl_setopt_array($curl, array(
		  CURLOPT_URL => "https://cekresipaket.com/jne",
		  CURLOPT_RETURNTRANSFER => true,
		  CURLOPT_ENCODING => "",
		  CURLOPT_MAXREDIRS => 10,
		  CURLOPT_TIMEOUT => 0,
		  CURLOPT_FOLLOWLOCATION => true,
		  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		  CURLOPT_CUSTOMREQUEST => "POST",
		  CURLOPT_POSTFIELDS => array('resi' => $resi,'courier' => 'jne'),
		));

		$response = curl_exec($curl);
		curl_close($curl);
		return $response;
	}
	public function parseResiPaket( $resi ){
		$response   = $this->scrapJNEcekResiPaket( $resi );
		$status     = false;
		$desc     	= [];
		$artrack    = [];
		$array 		= explode("<table>", $response);
		if( isset($array[1]) AND isset($array[2]) ){
			$deskripsi  = explode("</tr>", $array[1]);
			$desc 	 	= [];
			foreach( $deskripsi as $row ){
				$dess   = explode('</td><td>', $row);
				if(count($dess) == 2){
					$desc[strip_tags( $dess[0] )] = strip_tags( $dess[1] );
				}
			}

			$tracking  = explode("</tr>", $array[2]);
			$artrack 	 	= [];
			foreach( $tracking as $row ){
				$track   = explode('</td>', $row);
				if(count($track) == 5){
					$status    =  trim( strip_tags( $track[2] ) );
					$artrack[] =  [
									'date' => strip_tags( $track[0] ),
									'lokasi'  => trim( strip_tags( $track[1] ) ),
									'status'  => trim( strip_tags( $track[2] ) ),
									'desc'    => trim( strip_tags( $track[1] ) )
								];
				}
			}
		}
		return [
			"status"    => $status,
			"deskripsi" => $desc,
			"history"  => $artrack
		];
	}

	public function detectSend( $order ){
		if( true ){
				$output = "Tracking Belum Ada";
				$rest   = [];
				$status = "";

				$helper  = new MainHelper();
				$trxID	 = date("YmdHis");
				$helper->wlog( $trxID, $order->tracking_code, "pos_detectSend" );
				$parse   = false;
				if( $order->change_resi ){
					$data   = $datatracking = $this->getTracking( $order->tracking_code );
					$parse  = true;
				}
				else{
					$data   = $datatracking = $this->getTracking( $order->tracking_code );
					// if( $order->tracking_code == "0233652300019152" ){
						// var_export( $order->tracking_code );
						// var_export( $datatracking );
						// die();
					// }
					if( $data === false ){
						$data   = $datatracking = $this->parseResiPaket( $order->tracking_code );
						$parse  = true;
					}
				}

				$order->json_tracking = json_encode( $datatracking );
				$order->save();
				//var_export( $datatracking );
				$helper->wlog( $trxID, var_export( $data, true ), "pos_detectSend" );
				$delivered = null;
				if( $data ){
					// $body = json_decode($data["body"], true);
					// if( true ){
							$result = $data;
							// if( isset($result["manifest"]) ){

								/* if( $api ){
								} */

								$output = "";
								$deliveredBool = false;
								$delivered = false;
								if( isset($result["connote_history"]) ){
									$no = 1;
									$status   = "ON PROCESS";
									foreach( $result["connote_history"] as $key => $position ){
										$rest[]	=  [
														"no"=> $no,
														"deskripsi"=> $position["content"],
														"tanggal"=> $position["updated_at"],
														"no"=> $no
													];

										if( ($key + 1) == count($result["connote_history"])  ){
											if ($position["connote_state"] == "DELIVERED" ) {
												// Your code here
												$deliveredBool = true;
												$delivered = true;
												$status = "DELIVERED";
											} 
											else if( $position["connote_state"] == "RETURN" ||preg_match("/DELIVERED \(RETURN DELIVERY\)/", $position["connote_state"]) ){
												$deliveredBool = false;
												$delivered = false;
												$status = "RETURN TO SHIPPER";
											}
											else if( $position["connote_state"] == "PENDING" ){
												$deliveredBool = false;
												$delivered = false;
												$status = "PENDING";
											}
										}
										$no++;
									}
								}
								else{
									// var_export( $data );
									// die();
										$rest[] = "No Response";
								}

							// 	var_export( $status );
							// 	dd( $rest );
							// // }
						//$status = $result['cnote']["pod_status"];

					// }
				}

				// if( count($rest) ){
					// return $rest;
				// }
				// var_export( [$delivered, json_encode( $rest )] );
				// die();
				return [$delivered, json_encode( $rest ), $status ];
		}
	}



	public function getSellerOrigin(  ){

        $carts = Cart::where('user_id', auth()->user()->id)
			->select("owner_id")
			->groupBy("owner_id")
            ->get();


		$origin = [];
        foreach ($carts as $key => $seller) {
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select(["jne_origin", "delivery_pickup_latitude", "delivery_pickup_longitude", "zipcode"])->first();
			$origin[$seller->owner_id] = [ $shopOrigin->delivery_pickup_latitude, $shopOrigin->delivery_pickup_longitude, $shopOrigin->zipcode ];
		}

		return $origin;
	}

	public function getSellerOriginByOwner( $owner_id ){

        $carts = Cart::where('user_id', auth()->user()->id)
			->where('owner_id', $owner_id)
			->select("owner_id")
			->groupBy("owner_id")
            ->get();


		$origin = [];
        foreach ($carts as $key => $seller) {
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select(["jne_origin", "delivery_pickup_latitude", "delivery_pickup_longitude", "zipcode"])->first();
			$origin[$seller->owner_id] =  [ $shopOrigin->delivery_pickup_latitude, $shopOrigin->delivery_pickup_longitude, $shopOrigin->zipcode ];
		}

		return $origin;
	}

	public function getDestinationAdress( $address_id ){
		$ua 				= Address::where('id',  $address_id)->first();
		return [$ua->latitude, $ua->longitude, $ua->postal_code];
	}

    public function district($city_id){
        $district = District::where('city_id',$city_id)->first();
        return $district;
    }
    public function sellerWeight($carts){

        foreach ($carts as $key => $seller) {
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select(["jne_origin", "delivery_pickup_latitude", "delivery_pickup_longitude", "zipcode"])->first();
			$origin[$seller->owner_id] = [ $shopOrigin->delivery_pickup_latitude, $shopOrigin->delivery_pickup_longitude, $shopOrigin->zipcode ];
		}

		$sellerWeight = [];
        foreach ($origin as $key => $row) {
			$sellerWeight[$key] = [
								"origin" =>  $row,
								"weight" =>  Cart::where('user_id', Auth::user()->id)->where("owner_id", $key)->sum(DB::raw('weight * quantity')),
								"total" =>  Cart::where('user_id', Auth::user()->id)->where("owner_id", $key)->sum(DB::raw('(price * quantity) + markup'))
							];
		}
        return $sellerWeight;
    }



	function getShippingCost($carts, $index, $carrier = '', $seller, $address_id)
	{

		$arrOrigin 	= $this->getSellerOriginByOwner( $seller['seller_id'] );
		$shipping_type = get_setting('shipping_type');
		$admin_products = array();
		$seller_products = array();
		$admin_product_total_weight = 0;
		$admin_product_total_price = 0;
		$seller_product_total_weight = array();
		$seller_product_total_price = array();

		$cartItem = $carts[$index];
		$product = Product::find($cartItem['product_id']);

		if ($product->digital == 1) {
			return 0;
		}

		$_weight = [];
		$_price  = [];
		foreach ($carts as $key => $cart_item) {
			$item_product = Product::find($cart_item['product_id']);
			if ($item_product->added_by == 'admin') {
				array_push($admin_products, $cart_item['product_id']);

				// For carrier wise shipping
				if ($shipping_type == 'carrier_wise_shipping') {
					$admin_product_total_weight += ($item_product->weight * $cart_item['quantity']);
					$admin_product_total_price += (cart_product_price($cart_item, $item_product, false, false) * $cart_item['quantity']);
				}
			} else {
				$product_ids = array();
				$weight = 0;
				$price = 0;
				if (isset($seller_products[$item_product->user_id])) {
					$product_ids = $seller_products[$item_product->user_id];

					// For carrier wise shipping
					if ($shipping_type == 'carrier_wise_shipping') {
						$weight += $seller_product_total_weight[$item_product->user_id];
						$price += $seller_product_total_price[$item_product->user_id];
					}
				}

				$_weight[$cart_item['product_id']] = $cart_item['weight'] * $cart_item['quantity'];
				$_price[$cart_item['product_id']] =  ($cart_item['price'] * $cart_item['quantity']) + $cart_item['markup'];

				array_push($product_ids, $cart_item['product_id']);
				$seller_products[$item_product->user_id] = $product_ids;

				// For carrier wise shipping
				if ($shipping_type == 'carrier_wise_shipping') {
					$weight += ($item_product->weight * $cart_item['quantity']);
					$seller_product_total_weight[$item_product->user_id] = $weight;

					$price += (cart_product_price($cart_item, $item_product, false, false) * $cart_item['quantity']) + $cart_item['markup'];
					$seller_product_total_price[$item_product->user_id] = $price;
				}
			}
		}

		$totalweight = array_sum( $_weight );
		$price		 = array_sum( $_price );
		// var_export( $seller_products );
		// var_export( $seller_product_total_weight );
		// var_export( $seller_product_total_price );

		// echo $product->added_by;
		// die();

		if ($shipping_type == 'flat_rate') {
			return get_setting('flat_rate_shipping_cost') / count($carts);
		} elseif ($shipping_type == 'seller_wise_shipping') {
			if ($product->added_by == 'admin') {
				return get_setting('shipping_cost_admin') / count($admin_products);
			} else {
				$delivery_data = "";
				$destination        = $this->getDestinationAdress( $address_id );
				$dataorigin 			= "";
				// var_export( $arrOrigin );
				// die();
				foreach( $arrOrigin as $row ){
					$origin         = $row;
					$xprice 			= $this->getPrice( $row, $destination, ( $totalweight ), $price, 0 );
					$delivery_data  = $this->parseCourierOutput( $xprice );
				}

				// var_export( $delivery_data );
				// die();
				foreach( $delivery_data as $row ){

					if($seller["shipping_code"] == ""){
						return [
							0,
							$dataorigin,
							$destination->code,
							$row["service_code"]." / ".$row["service_display"],
							$price,
							$row
						];
					}
					else if( $row["service_code"] == $seller["shipping_code"] ){
						return [
							$row['price'] / count($seller_products[$product->user_id]),
							$origin,
							$destination,
							$row["service_code"]." / ".$row["service_display"],
							$price,
							$row
						];
					}
				}


				return [
					30000 / count($seller_products[$product->user_id]),
					$dataorigin,
					$destination->code,
					$row["service_code"]." / ".$row["service_display"],
					$price,
					$row
				];
			}
		} elseif ($shipping_type == 'area_wise_shipping') {
			$shipping_info = Address::where('id', $carts[0]['address_id'])->first();
			$city = City::where('id', $shipping_info->city_id)->first();
			if ($city != null) {
				if ($product->added_by == 'admin') {
					return $city->cost / count($admin_products);
				} else {
					return $city->cost / count($seller_products[$product->user_id]);
				}
			}
			return 0;
		} elseif ($shipping_type == 'carrier_wise_shipping') { // carrier wise shipping
			$user_zone = Address::where('id', $carts[0]['address_id'])->first()->country->zone_id;
			if ($carrier == null || $user_zone == 0) {
				return 0;
			}

			$carrier = Carrier::find($carrier);
			if ($carrier->carrier_ranges->first()) {
				$carrier_billing_type   = $carrier->carrier_ranges->first()->billing_type;
				if ($product->added_by == 'admin') {
					$itemsWeightOrPrice = $carrier_billing_type == 'weight_based' ? $admin_product_total_weight : $admin_product_total_price;
				} else {
					$itemsWeightOrPrice = $carrier_billing_type == 'weight_based' ? $seller_product_total_weight[$product->user_id] : $seller_product_total_price[$product->user_id];
				}
			}

			foreach ($carrier->carrier_ranges as $carrier_range) {
				if ($itemsWeightOrPrice >= $carrier_range->delimiter1 && $itemsWeightOrPrice < $carrier_range->delimiter2) {
					$carrier_price = $carrier_range->carrier_range_prices->where('zone_id', $user_zone)->first()->price;
					return $product->added_by == 'admin' ? ($carrier_price / count($admin_products)) : ($carrier_price / count($seller_products[$product->user_id]));
				}
			}
			return 0;
		} else {
			if ($product->is_quantity_multiplied && ($shipping_type == 'product_wise_shipping')) {
				return  $product->shipping_cost * $cartItem['quantity'];
			}
			return $product->shipping_cost;
		}
	}

	private function isAssoc(array $array): bool
	{
		if ($array === []) {
			return false;
		}

		return array_keys($array) !== range(0, count($array) - 1);
	}
}
