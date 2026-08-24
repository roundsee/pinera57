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


class JneHelper{
	
	// Declare -----------------------------
	protected $devmode  = false;
	protected $username;
	protected $api_key;
	protected $url;
	
	public function curl( $url, $method = 'get', $data = '', $header = array(), $keep = true ){
		global $ch, $curl_cookie_file;
		$res = array();
		if ( false == $ch ){
		  $ch = curl_init();
		}
  
		$_header = array(
		  'Accept-Language: en-US,en;q=0.7,fr;q=0.3',
		  'Accept-Encoding: gzip, deflate',
		  );
		$header += $_header;
		curl_setopt($ch, CURLOPT_URL, $url);  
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
		// var_export( $header );
		// die();
  
		if ( 'post' == $method AND '' != $data ){
		  curl_setopt($ch, CURLOPT_POST, true);
		  curl_setopt($ch, CURLOPT_POSTFIELDS, $data);  
		  // var_export( $header );
		  // die();
		}
  
		if ( strpos($url, 'https://') !== false ){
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
		if( $this->devmode ){
			$this->username = "TESTAPI";
			$this->api_key  = "25c898a9faea1a100859ecd9ef674548";
			$this->url      = "http://apiv2.jne.co.id:10102";
		}
		else{
			$this->username = "SUPI";
			$this->api_key  = "b25bc889bb057436ce25ff85afb16f40";
			$this->url      = "http://apiv2.jne.co.id:10101";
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
	public function getPrice( $from, $thru, $weight, $cod = 0 ){
		if( $this->devmode ){
			$request = [
				"username" => $this->username,
				"api_key"   => $this->api_key,
				"from"   => "CGK10000",
				"thru"   => "BDO10000",
				"weight"   => $weight,
			];
		}
		else{
			$request = [
				"username" => $this->username,
				"api_key"   => $this->api_key,
				"from"   => $from,
				"thru"   => $thru,
				"weight"   => $weight,
			];
		}
		
		$trxID = date("YmdHis");
		// Yii::$app->Extra->wLog();
		$helper  = new MainHelper();
		$trxID	 = date("YmdHis");
		$helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "getJnePrice" );
	
		$response = $this->curl(	$this->url."/tracing/api/pricedev", "post", http_build_query( $request ), [		
			'Accept: application/json',
			'Content-Type: application/x-www-form-urlencoded',
		]);
		// echo var_export( $this->url."/tracing/api/pricedev", true ) ;
		// echo var_export( $response, true ) ;
		// die();
		// Log::debug($trxID. " RES: ".var_export( $response, true ) ." jne_price");
		// Yii::$app->Extra->wLog($trxID, "RES: ".var_export( $response, true ), "jne_price");
		$helper->wlog( $trxID, " REQ: ".var_export( $response, true ) , "getJnePrice" );
		
		$response['body'] = json_decode( $response['body'], true );
		foreach( $response['body']['price'] as $key => $row ){
			// dd( $response['body']['price'][$key]  );
			// echo $row;
			// dd( $row );
			// if( in_array( $key,  ["price"] ) ){
				// echo $cod;
				// die();
				if( $cod ){
					$total =  ( $response['body']['price'][$key]['price'] );
					// echo $total;
					// die();
				}
				else{
					$total =  ( $response['body']['price'][$key]['price'] );
				}
				$response['body']['price'][$key]['price'] = $total;
			// }
			
			if( !in_array( $row['service_display'],  ["CTC", "REG"] ) ){
				unset( $response['body']['price'][$key] );
			}
			// $response['body']['price'][$key]['price'] = ( $row['price'] + 2000 );
			// $helper->wlog( $trxID, "-->".var_export(  $row, true ), "getJnePrice" );
		}
		if( $response['code'] == 200 ){
			return $response['body'];
		}
		return false;		
	}
	
	public function parseCourierOutput( $array ){
		$out = [];
		foreach( $array as $row ){
			if( substr($row['service_display'], 0, 3) == "JTR" || $row['etd_from'] == 0 ){
				continue;
			}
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
	public function getTracking( $value ){
		$request = [
			"username" => $this->username,
			"api_key"   => $this->api_key,
		];
		$trxID = date("YmdHis");
		// Yii::$app->Extra->wLog($trxID, "HOST: ".$this->url."/tracing/api/list/v1/cnote/".$value."", "jne_tracking");
		// Yii::$app->Extra->wLog($trxID, "REQ: ".var_export( $request, true ), "jne_tracking");
	
		$helper  = new MainHelper();
		$trxID	 = date("YmdHis");
		$helper->wlog( $trxID, " HOST: ".$this->url."/tracing/api/list/v1/cnote/".$value , "detectSend" );
		// $helper->wlog( $trxID, " REQ: ".var_export($request, true) , "detectSend" );
		// $helper->wlog( $trxID, " REQ: ".var_export( $request, true ) , "detectSend" );
		
		$response = $this->curl(	$this->url."/tracing/api/list/v1/cnote/".$value."", "post", http_build_query( $request ), [	
			'Content-Type: application/x-www-form-urlencoded',
		]);
		// $helper->wlog( $trxID, " RES: ".var_export( $response, true ) , "detectSend" );
		// Yii::$app->Extra->wLog($trxID, "RES: ".var_export( $response, true ), "jne_tracking");
		
		if( $response['code'] == 200 ){
			if( $this->devmode ){
				$response['body'] = '{
									"cnote": {
										"cnote_no": "XXXXXXXXXXXXXXX",
										"reference_number": "CLJN-1603876198528",
										"cnote_origin": "PKY20700",
										"cnote_destination": "AMQ20301",
										"cnote_services_code": "REG",
										"servicetype": "REG19",
										"cnote_cust_no": "80568801",
										"cnote_date": "2020-10-30T12:27:30.000+07:00",
										"cnote_pod_receiver": "NORMA BUGIS",
										"cnote_receiver_name": "JUITA RUMKEL",
										"city_name": "AIR BUAYA/BURU UTARA BARAT",
										"cnote_pod_date": "06 NOV 2020  11:00",
										"pod_status": "DELIVERED",
										"last_status": "DELIVERED TO [NORMA BUGIS | 06-11-2020 11:00 | AMBON ]",
										"cust_type": "999",
										"cnote_amount": "94000",
										"cnote_weight": "1.2",
										"pod_code": "D01",
										"keterangan": "YANG BERSANGKUTAN",
										"cnote_goods_descr": "BAJAKAH TAMPALA",
										"freight_charge": "94000",
										"shippingcost": "94000",
										"insuranceamount": "0",
										"priceperkg": "78333.3333333333333333333333333333333333",
										"signature": "https://s3-ap-southeast-1.amazonaws.com/pod.paket.id/xxxxx.svg",
										"photo": "https://s3-ap-southeast-1.amazonaws.com/pod.paket.id/xxxxxx.jpeg",
										"long": "106.840608",
										"lat": "-6.345136",
										"estimate_delivery": " Days"
									},
									"detail": [
										{
											"cnote_no": "4808012000000159",
											"cnote_date": "30-10-2020 12:27",
											"cnote_weight": "1.2",
											"cnote_origin": "PANGKALANBUN",
											"cnote_shipper_name": "HERBAL ZONE",
											"cnote_shipper_addr1": "ARUT SELATAN KOTAWARINGIN LAM",
											"cnote_shipper_addr2": ", KAB. KOTAWARINGIN BARAT KAL",
											"cnote_shipper_addr3": "MANTAN TENGAH 74111",
											"cnote_shipper_city": "KAB. KOTAWARINGIN B",
											"cnote_receiver_name": "JUITA RUMKEL",
											"cnote_receiver_addr1": "DESA TANJUNG KARANG, AIR BUAYA",
											"cnote_receiver_addr2": ", KAB. BURU MALUKU 97572",
											"cnote_receiver_addr3": null,
											"cnote_receiver_city": "AIR BUAYA/BURU UTARA"
										}
									],
									"history": [
										{
											"date": "30-10-2020 08:04",
											"desc": "RECEIVED AT SORTING CENTER  [PALANGKARAYA]",
											"code": "OP1"
										},
										{
											"date": "30-10-2020 12:27",
											"desc": "SHIPMENT RECEIVED BY JNE COUNTER OFFICER AT  [PANGKALANBUN]",
											"code": "RC1"
										},
										{
											"date": "30-10-2020 16:13",
											"desc": "PROCESSED AT SORTING CENTER  [PKY, AGEN PANGKALAN BUN]",
											"code": "OP2"
										},
										{
											"date": "02-11-2020 03:37",
											"desc": "DEPARTED FROM TRANSIT  [GATEWAY , JAKARTA]",
											"code": "TP4"
										},
										{
											"date": "04-11-2020 04:12",
											"desc": "RECEIVED AT WAREHOUSE   [AMQ, OPR INBOUND]",
											"code": "IP1"
										},
										{
											"date": "04-11-2020 06:15",
											"desc": "SHIPMENT FORWARDED FROM TRANSIT CITY TO DESTINATION CITY [AMQ, OPR TRANSIT DAERAH]",
											"code": "OP3"
										},
										{
											"date": "04-11-2020 11:38",
											"desc": "RECEIVED AT INBOUND STATION  [AMQ, OPR TRANSIT DAERAH]",
											"code": "IP2"
										},
										{
											"date": "04-11-2020 13:33",
											"desc": "SHIPMENT FORWARDED TO DESTINATION [AIR BUAYA/BURU UTARA BARAT]",
											"code": "OP3"
										},
										{
											"date": "06-11-2020 11:00",
											"desc": "DELIVERED TO [NORMA BUGIS | 06-11-2020 11:00 | AMBON ]",
											"code": "D01"
										}
									]
								}
								';
			}
			return json_decode( $response['body'], true );
		}
		$helper->wlog( date("YmdHis"), var_export( $response, true ), "detectSend" );
		return false;		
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
		if( in_array(strtolower("jne"), ['jne'] ) ){
				$output = "Tracking Belum Ada";
				$rest   = [];
				$status = "";
				
				$helper  = new MainHelper();
				$trxID	 = date("YmdHis");
				$helper->wlog( $trxID, $order->tracking_code, "detectSend" );
				$parse   = false;
				if( $order->change_resi ){
					$data   = $datatracking = $this->parseResiPaket( $order->tracking_code );
					$parse  = true;
				}
				else{
					//$data   = $datatracking = $this->getTracking( $order->tracking_code );
					// if( $order->tracking_code == "0233652300019152" ){
						// var_export( $order->tracking_code );
						// var_export( $datatracking );
						// die();
					// }
					//if( $data === false ){
					//	$data   = $datatracking = $this->parseResiPaket( $order->tracking_code );
					//	$parse  = true;
					//}
					$data = false;
				}
				//var_export( $datatracking );
				$helper->wlog( $trxID, var_export( $data, true ), "detectSend" );
				// var_export( $data );
				// die();
				$delivered = null;
				if( $data ){
					// $body = json_decode($data["body"], true);
					// if( true ){
							$result = $data;
							// if( isset($result["manifest"]) ){
								
								/* if( $api ){
								} */
								
								$output = "";
								if( isset($result["history"]) ){
									$no = 1;
									foreach( $result["history"] as $position ){
										$rest[]	=  [
														"no"=> $no,
														"deskripsi"=> $position["desc"],
														"tanggal"=> $position["date"],
														"no"=> $no
													];
										$no++;
									}
									$delivered   = "on_the_way";
								}
								else{
									$rest[] = $data["error"];
								}
								if ( $parse ){
									
									if( ((isset($data['status']) && $data['status'] == "Terkirim"))){	
										$delivered = true;
										$status = "DELIVERED";
									}
									else{
										$delivered = false;
									}
								}
								else{
									if( ((isset($result['cnote']["pod_status"])))){
										$status = $result['cnote']["pod_status"];	
									}
									if( ((isset($result['cnote']["pod_status"]) && $result['cnote']["pod_status"] == "DELIVERED"))){	
										$delivered = true;
									}
									else{
										if( !$delivered ){
											$delivered = false;
										}
									}
									
								}
							// }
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
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select("jne_origin")->first();
			$origin[$seller->owner_id] = $shopOrigin->jne_origin;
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
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select("jne_origin")->first();
			$origin[$seller->owner_id] = $shopOrigin->jne_origin;
		}
		
		return $origin;
	}
	
	public function getDestinationAdress( $address_id ){  
		$ua 				= Address::where('id',  $address_id)->first();
        // $district           = $this->district( $ua->city_id );
        // $jnedestination     = $this->search( $ua->district_name, $district->kabupaten, $district->city );
		// return $jnedestination;
        $district           = $this->district( $ua->city_id );
        // $jnedestination     = $this->search( $ua->district_name, $district->kabupaten, $district->city );
		return json_decode( file_get_contents("https://uahcorner.id/cart/getapidestinationcode?k=".$ua->district_id."") );
	}
	
    public function district($city_id){
        $district = District::where('city_id',$city_id)->first();
        return $district; 
    }
    public function sellerWeight($carts){
       
        foreach ($carts as $key => $seller) {
			$shopOrigin = Shop::where("user_id", $seller->owner_id)->select("jne_origin")->first();
			$origin[$seller->owner_id] = $shopOrigin->jne_origin;
		}
		
		$sellerWeight = [];
        foreach ($origin as $key => $row) {
			$sellerWeight[$key] = [  
								"origin" =>  $row,
								"weight" =>  Cart::where('user_id', Auth::user()->id)->where("owner_id", $key)->sum(DB::raw('weight * quantity'))
							];
		}
        return $sellerWeight; 
    }
	 
	
		
	function getShippingCost($carts, $index, $carrier = '', $seller, $address_id)
	{
		
		$arrOrigin 	= $this->getSellerOriginByOwner( $seller['seller_id'] );
		// var_export( $arrOrigin );
		// die();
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

				array_push($product_ids, $cart_item['product_id']);
				$seller_products[$item_product->user_id] = $product_ids;

				// For carrier wise shipping
				if ($shipping_type == 'carrier_wise_shipping') {
					$weight += ($item_product->weight * $cart_item['quantity']);
					$seller_product_total_weight[$item_product->user_id] = $weight;

					$price += (cart_product_price($cart_item, $item_product, false, false) * $cart_item['quantity']);
					$seller_product_total_price[$item_product->user_id] = $price;
				}
			}
		}
		
		// var_export( $_weight );
		$totalweight = array_sum( $_weight );
		// var_export( $seller_products );
		// var_export( $seller_product_total_weight );
		// var_export( $seller_product_total_price );
		// die();
		
		// echo $weight;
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
				foreach( $arrOrigin as $row ){
					$dataorigin  		= $row;
					
					// $delivery_data  == Cache::remember( $row."xyx".$destination->code."xyx".(string)ceil( $totalweight ), 5000, function () use ( $row, $destination, $totalweight ) {
						$delivery_data =   $this->parseCourierOutput( $this->getPrice( $row, $destination->code, ( $totalweight ) )['price'] );
					// });
				}
				
				foreach( $delivery_data as $row ){
					
					if($seller["shipping_code"] == ""){
						return [
							0,
							$dataorigin,
							$destination->code,
							$row["service_code"]." / ".$row["service_display"]
						];
					}
					else if( $row["service_code"] == $seller["shipping_code"] ){
						return [
							$row['price'] / count($seller_products[$product->user_id]),
							$dataorigin,
							$destination->code,
							$row["service_code"]." / ".$row["service_display"]
						];
					}
				}
				
				
				return [
					30000 / count($seller_products[$product->user_id]),
					$dataorigin,
					$destination->code,
					$row["service_code"]." / ".$row["service_display"]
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
}
