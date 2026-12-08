<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/*
Sample response from WHMCS:

Array
(
    [status] => Active
    [registeredname] => Oliver Hellwig
    [email] => oliver.hellwig@data443.com
    [serviceid] => 2015
    [productid] => 45
    [productname] => testlicense
    [regdate] => 2021-04-23 00:00:00
    [nextduedate] => 0000-00-00
    [billingcycle] => Free Account
    [validdomain] => gdpr-1041.local,www.gdpr-1041.local
    [validip] => 127.0.0.1
    [validdirectory] => C:\Users\OliverHellwig\Local Sites\gdpr-1041\app\public\wp-content\plugins\intelly-welcome-bar-pro\includes\classes\utils
    [customfields] => Count=50
    [md5hash] => 4990220a9c74db299a286bfc380f1bac
    [checkdate] => 20210426
    [localkey] => ==QfiYjM0ATMyAjMiojIlRXYkt2Ylh2YiwiIjFmYxYGM4MzYmJmN4ITY5kjMiRGN3MWOhBjMyATO5QjI
6ICazFGa1QWbiwiIzxWa0VHXcNXZzNXYsNGXcNXZkVHbj5Wacx1byBXLyFmYtUWbvNGbldXL5xGblRnb
pxFXz5WanVHbwxFX05WZ052bj1Cc3xFXjlGbiVHccxFcwFGXcFDNwETLyBHZnxFXzVGdpNFIsF2YvxEX
cdWa3xGblhkclZXas9EXcNnclNXVcxlODJiOikncvR3YlJXakRWasFmdiwiIx4CMuAjL3ITMiojIwlGZ
pxWY2JCLiwWYj9GbuEDNwETLyBHZn5yd3dHLsF2YvxmLxQDMx0icwR2ZiojIulWYt9GZklGbhZnIsICd
uV3bjNWQgUWZyZkI6ISZsNWejdmbpxGbpJmIsICMw0CMw0CMwADMiojIlRXYkVWdkRHel5mIsICMwoDM
woDMwAyMy0CNw0SMyAjMiojIlRXYkdWZyJCLiU2cuV2YpxGdzVGdiojIl1WYuR3Y1R2byBnIsISN0IiO
iQWa0NWdk9mcwJCLiUTMwIjI6ICZpV2YpZnclNnIsISbvNmLzQDNhRXYkB0ZpdHbsVGauIXZ2lGbvJiO
iwWah1WZiwiInl2dsxWZIBiclZXas9kI6ISZtFmbkVmclR3cpdWZyJCLiUmdpR3YBJiOiMXd0FGdzJye
6088cb198a9fe1ddd2f84f38a1142526733af0d7903f5dca294f64b8cc0e0852
    [remotecheck] => 1
)

*/

class IRPP_WHMCS_License {

    public function __construct() {
    }

    function type()
    {
        return 'WHMCS';
    }

    public function init() {
        //add_filter( 'cron_schedules', array( $this, 'add_schedules'   ) );
        //add_action( 'wp',             array( $this, 'schedule_Events' ) );
        //add_action('irpp_daily_scheduled_events', array($this, 'checkLicense'));
        add_action('admin_init', array($this, 'pluginUpdater'));
    }

    function pluginUpdater() {
        global $irpp;
		
		if ( $irpp->Options->getExpiredLicense() == true )
			return;

		$args=array(
            'version' => IRPP_PLUGIN_VERSION
            , 'license'=> $irpp->Options->getLicenseKey()
            , 'item_name' => IRPP_EDD_NAME
            , 'author' 	=> IRPP_PLUGIN_AUTHOR
        );
        $irppUpdater = new IRPP_EDD_SL_Plugin_Updater(IRPP_LICENSE_SERVER, IRPP_PLUGIN_FILE, $args);
    
	}

    //activate the new license key
    function activate($key) {
        global $irpp;

        $licensekey = $key;
        $localkey = $irpp->Options->getLocalKey();
        $this->deactivate();
        
        $results = $this->check_license($licensekey, $localkey);
        
        $result = false;
        switch ($results['status']) {
            case "Active":
                $result = true;
                $irpp->Options->setLicenseKey($licensekey);
                $irpp->Options->setLicenseSuccess(true);
                $irpp->Options->setExpiredLicense(false);
                $results['description'] = "Successful license activation";
                break;
            case "Invalid":
                $results['description'] = "License key is Invalid";
                break;
            case "Expired":
                $result = true;
                $irpp->Options->setLicenseKey($licensekey);
                $irpp->Options->setLicenseSuccess(true);
                $irpp->Options->setExpiredLicense(true);
                $results['description'] = "License key is Expired";
                break;
            case "Suspended":
                $results['description'] = "License key is Suspended";
                break;
            default:
                $results['description'] = "Invalid Response";
                break;
        }
        $irpp->Options->setLicense($results);
        return $result;
    }

    //deactivate the installed license
    function deactivate() {
        global $irpp;
        $irpp->Options->setLicenseKey('');
        $irpp->Options->setLocalKey(false);
        $irpp->Options->setLicense(FALSE);
        $irpp->Options->setLicenseSuccess(FALSE);
        $irpp->Options->setExpiredLicense(FALSE);
        $data=array(
            'status'=> 'Deactivated'
        );
        $irpp->Options->setLicense($data);
        return true;
    }

    //retrieve if the current license used is stil valid or not
    public function hasPremium($override=FALSE) {
        return $this->check();
    }

    public function check() {
        global $irpp;
        $licensekey = $irpp->Options->getLicenseKey();
        $localkey = $irpp->Options->getLocalKey();
        $results = $this->check_license($licensekey, $localkey);
        return $results['status'] == 'Active';
    }

    function check_license($licensekey, $localkey='') {
    
        // Enter the url to your WHMCS installation here
        $whmcsurl = 'https://orders.data443.com/';
        // Must match what is specified in the MD5 Hash Verification field
        // of the licensing product that will be used with this check.
        $licensing_secret_key = 'inline';
        // The number of days to wait between performing remote license checks
        $localkeydays = 1;
        // The number of days to allow failover for after local key expiry
        $allowcheckfaildays = 5;
    
        $check_token = time() . md5(mt_rand(100000000, mt_getrandmax()) . $licensekey);
        $checkdate = gmdate("Ymd");
        $domain = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field($_SERVER['SERVER_NAME']) : 'UNKNOWN';
        $usersip = isset($_SERVER['SERVER_ADDR']) ? sanitize_text_field($_SERVER['SERVER_ADDR']) : (isset($_SERVER['LOCAL_ADDR']) ? sanitize_text_field($_SERVER['LOCAL_ADDR']) : '127.0.0.1');
        $dirpath = dirname(__FILE__);
        $verifyfilepath = 'modules/servers/licensing/verify.php';
        $localkeyvalid = false;
        if ($localkey) {
            $localkey = str_replace("\n", '', $localkey); # Remove the line breaks
            $localdata = substr($localkey, 0, strlen($localkey) - 32); # Extract License Data
            $md5hash = substr($localkey, strlen($localkey) - 32); # Extract MD5 Hash
            if ($md5hash == md5($localdata . $licensing_secret_key)) {
                $localdata = strrev($localdata); # Reverse the string
                $md5hash = substr($localdata, 0, 32); # Extract MD5 Hash
                $localdata = substr($localdata, 32); # Extract License Data
                $localdata = base64_decode($localdata);
                $localkeyresults = json_decode($localdata, true);
                $originalcheckdate = $localkeyresults['checkdate'];
                if ($md5hash == md5($originalcheckdate . $licensing_secret_key)) {
                    $localexpiry = gmdate("Ymd", mktime(0, 0, 0, gmdate("m"), gmdate("d") - $localkeydays, gmdate("Y")));
                    if ($originalcheckdate > $localexpiry) {
                        $localkeyvalid = true;
                        $results = $localkeyresults;
                        $validdomains = explode(',', $results['validdomain']);
                        if (isset($_SERVER['SERVER_NAME']) && !in_array($_SERVER['SERVER_NAME'], $validdomains)) {
                            $localkeyvalid = false;
                            $localkeyresults['status'] = "Invalid";
                            $results = array();
                        }
                        $validips = explode(',', $results['validip']);
                        if (!in_array($usersip, $validips)) {
                            $localkeyvalid = false;
                            $localkeyresults['status'] = "Invalid";
                            $results = array();
                        }
                        $validdirs = explode(',', $results['validdirectory']);
                        if (!in_array($dirpath, $validdirs)) {
                            $localkeyvalid = false;
                            $localkeyresults['status'] = "Invalid";
                            $results = array();
                        }
                    }
                }
            }
        }
        if (!$localkeyvalid) {
            $responseCode = 0;
            $postfields = array(
                'licensekey' => $licensekey,
                'domain' => $domain,
                'ip' => $usersip,
                'dir' => $dirpath,
            );
            if ($check_token) $postfields['check_token'] = $check_token;

            $body = array();
            foreach ($postfields AS $k=>$v) {
                $body[$k] = $v;
            }

            $args = array(
                'body' => $body,
                'timeout' => 30,
                'httpversion' => 1.0,
                'headers' => array(),
                'cookies' => array(),
            );

            $response = wp_remote_post( $whmcsurl . $verifyfilepath, $args );
            $responseCode = $response['response']['code'];
            $data = $response['body'];

            if ($responseCode != 200) {
                $localexpiry = gmdate("Ymd", mktime(0, 0, 0, gmdate("m"), gmdate("d") - ($localkeydays + $allowcheckfaildays), gmdate("Y")));
                if ($originalcheckdate > $localexpiry) {
                    $results = $localkeyresults;
                } else {
                    $results = array();
                    $results['status'] = "Invalid";
                    $results['description'] = "Remote Check Failed";
                    return $results;
                }
            } else {
                preg_match_all('/<(.*?)>([^<]+)<\/\\1>/i', $data, $matches);
                $results = array();
                foreach ($matches[1] AS $k=>$v) {
                    $results[$v] = $matches[2][$k];
                }

                if ( !isset($results['status']) ) {
                    // website is down
                    $localexpiry = gmdate("Ymd", mktime(0, 0, 0, gmdate("m"), gmdate("d") - ($localkeydays + $allowcheckfaildays), gmdate("Y")));
                    if ($originalcheckdate > $localexpiry) {
                        $results = $localkeyresults;
                    } else {
                        $results = array();
                        $results['status'] = "Invalid";
                        $results['description'] = "Remote Check Failed";
                        return $results;
                    }
                }
            }
            if ( isset( $results['md5hash'] ) && $results['md5hash'] ) {
                if ($results['md5hash'] != md5($licensing_secret_key . $check_token)) {
                    $results['status'] = "Invalid";
                    $results['description'] = "MD5 Checksum Verification Failed";
                    return $results;
                }
            }
            if ( $results['status'] == "Active" || $results['status'] == "Expired" ) {
                $results['checkdate'] = $checkdate;
                $data_encoded = json_encode($results);
                $data_encoded = base64_encode($data_encoded);
                $data_encoded = md5($checkdate . $licensing_secret_key) . $data_encoded;
                $data_encoded = strrev($data_encoded);
                $data_encoded = $data_encoded . md5($data_encoded . $licensing_secret_key);
                $data_encoded = wordwrap($data_encoded, 80, "\n", true);
                $results['localkey'] = $data_encoded;
                global $irpp;
                $irpp->Options->setLocalKey($data_encoded);
            }
            $results['remotecheck'] = true;
        }
        unset($postfields,$data,$matches,$whmcsurl,$licensing_secret_key,$checkdate,$usersip,$localkeydays,$allowcheckfaildays,$md5hash);
        return $results;
    }
}