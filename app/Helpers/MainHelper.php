<?php
namespace App\Helpers;

use App\Models\KartuStok;
use App\Models\Product;
use App\Models\ProductStock;

class MainHelper 
{
  
	public static function bikinnextID(){
		$ref = microtime(true);
		$sec = $ref | 0;
		return sprintf("%d%'08d", $sec, ($ref - $sec) * 100000000);
	}
	
	public function logCode(){
		return  date("Ymdhi").substr( str_shuffle('123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz'), 0, 6 );
	}
	public function courierList(){
		return [
			"jne" => "JNE",
			"sicepat" => "Sicepat",
			"jnt" => "JNT",
			"anteraja" => "Anter Aja",
			"pos" => "POS Indonesia",
		];
	}
	public static function wLog($micro, $str, $file ="web") {
		$file = str_replace('.php','',$file);
		$file = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $file);
		$jamtgl = date("Ymdhis");
		$str = $jamtgl.': ['.$micro.'] '.$str;
		$jamnyah = date("Ymd");
		$logDir = storage_path('logs');

		if (!is_dir($logDir)) {
			@mkdir($logDir, 0755, true);
		}

		$fileLoc = $logDir.DIRECTORY_SEPARATOR.'log_'.$file.'_'.$jamnyah.'.log';
		@file_put_contents($fileLoc, $str.PHP_EOL, FILE_APPEND | LOCK_EX);
	}
	
	
    public function mutasikartustok( $product_id, $oldqty, $qty, $keterangan, $codetrx = "", $done = false ){
		if( $qty ){
			$model = ProductStock::where("id", $product_id)->first(); 
			// if( $model ){
				$kartustok = new KartuStok;
					$kartustok->product_id 		 = $model->product_id;
					$kartustok->product_stock_id = $product_id;
					if( $qty > 0 ){
						$kartustok->masuk      = $qty;
						$kartustok->keluar     = 0;
					}
					else{
						$kartustok->masuk      = 0;
						$kartustok->keluar     = -1 * $qty;
					}
					$kartustok->balance    = $oldqty + $qty;
					$kartustok->keterangan = $keterangan;
					$kartustok->created_at = date("Y-m-d H:i:s");
					$kartustok->codetrx    = $codetrx;
				$kartustok->save();
			// } 
			
			if( !$done ){
				$product = Product::where("id", $model->product_id)->first();
				if( isset($product->formula) && $product->formula ){
					$formula = json_decode( $product->formula, true );
					foreach( $formula as $key => $row ){
						$psstok = ProductStock::where("product_id",  $key)->first();
						if( isset( $psstok->id ) ){
							$this->mutasikartustok($psstok->id, $psstok->qty, ($qty*$row), $keterangan, $codetrx, true); 
							$psstok->qty = $psstok->qty + ($qty*$row);
							$psstok->save();
						}
					}
				}
			}
		}
		return true;
	}
}
