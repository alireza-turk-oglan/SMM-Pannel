<?php


namespace samyar;


class logController {
	/**
	 * @param $uid
	 * @param $content
	 *
	 * @param string $type
	 *
	 * @return bool
	 */

    private static $instance = null;

    public static function getInstance()
    {
        if (self::$instance == null) {
            self::$instance = new self();
        }

        return self::$instance;
    }


	public function add($uid,$content,$type=""){
		global $wpdb;

		if(!isset($uid) || empty($uid)){
			return false;
		}
		if(!isset($content) || empty($content)){
			return false;
		}


		// was: Log::insert([...]) - the returned model is discarded, only the INSERT runs.
		$wpdb->insert($wpdb->prefix . 'samyar_log', ['uid'=>$uid,'content'=>$content,'type'=>$type,'created_at'=>current_time( 'mysql' )]);
	}
}