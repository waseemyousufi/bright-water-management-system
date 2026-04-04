<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Setting;
use App\Models\PosSetting;
use App\Models\Client;
use App\Models\CurrencyConverter;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\UserWarehouse;
use App\Models\sms_gateway;
use File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Intervention\Image\ImageManagerStatic as Image;
use \Nwidart\Modules\Facades\Module;
use Illuminate\Support\Facades\Config;

class SettingsController extends Controller
{
    private function isAdminUser($user)
    {
        if (!$user) {
            return false;
        }

        if ((int) $user->role_id === 1 || (int) $user->id === 1) {
            return true;
        }

        if ($user->roles()->where('id', 1)->exists()) {
            return true;
        }

        $roles = $user->roles()->get(['id', 'name', 'label']);

        if ($roles->contains(function ($role) {
            return (int) $role->id === 1;
        })) {
            return true;
        }

        $roleNames = $roles
            ->pluck('name')
            ->merge($roles->pluck('label'))
            ->filter()
            ->map(function ($name) {
                return strtolower(trim($name));
            });

        $adminRoleNames = collect([
            'owner',
            'admin',
            'administrator',
            'super admin',
            'superadmin',
        ]);

        if ($roleNames->intersect($adminRoleNames)->isNotEmpty()) {
            return true;
        }

        $role = $user->roles()->with('permissions')->first();
        if ($role && $role->permissions) {
            $permissions = $role->permissions->pluck('name');
            if (
                $permissions->contains('setting_system')
                && $permissions->contains('permissions_view')
            ) {
                return true;
            }
        }

        return false;
    }


    //-------------- Update  Settings ---------------\\

    public function update(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'update', Setting::class);

        $setting = Setting::findOrFail($id);
        $currentAvatar = $setting->logo;
        if ($request->logo != $currentAvatar) {

            $image = $request->file('logo');
            $path = storage_path('app/public/images');
            if (!is_dir($path)) {
                @mkdir($path, 0755, true);
            }
            $filename = rand(11111111, 99999999) . $image->getClientOriginalName();

            $image_resize = Image::make($image->getRealPath());
            $image_resize->resize(80, 80);
            $image_resize->save($path . '/' . $filename);

            $storageLogo = $path . '/' . $currentAvatar;
            $publicLogo = public_path('/images/' . $currentAvatar);
            if (file_exists($storageLogo) || file_exists($publicLogo)) {
                if ($setting->logo != 'logo-default.png') {
                    if (file_exists($storageLogo)) {
                        @unlink($storageLogo);
                    }
                    if (file_exists($publicLogo)) {
                        @unlink($publicLogo);
                    }
                }
            }
        } else {
            $filename = $currentAvatar;
        }
        if ($request['currency'] != 'null') {
            $currency = $request['currency'];
        } else {
            $currency = null;
        }

        if ($request['client'] != 'null') {
            $client = $request['client'];
        } else {
            $client = null;
        }

        if ($request['warehouse'] != 'null') {
            $warehouse = $request['warehouse'];
        } else {
            $warehouse = null;
        }

        if ($request['sms_gateway'] != 'null') {
            $sms_gateway = $request['sms_gateway'];
        } else {
            $sms_gateway = null;
        }

        if ($request['default_language'] != 'null') {
            $default_language = $request['default_language'];
        } else {
            $default_language = 'en';
        }
        Setting::whereId($id)->update([
            'currency_id' => $currency,
            'client_id' => $client,
            'warehouse_id' => $warehouse,
            'email' => $request['email'],
            'default_language' =>  $default_language,
            'CompanyName' => $request['CompanyName'],
            'CompanyPhone' => $request['CompanyPhone'],
            'CompanyAdress' => $request['CompanyAdress'],
            'footer' => $request['footer'],
            'developed_by' => $request['developed_by'],
            'is_invoice_footer' => $request['is_invoice_footer'] == 'true' ? 1 : 0,
            'invoice_footer' => $request['invoice_footer'],
            'sms_gateway' => $sms_gateway,
            'logo' => $filename,
        ]);

        $this->setEnvironmentValue([
            'APP_TIMEZONE' => $request['timezone'] !== null ? '"' . $request['timezone'] . '"' : '"UTC"',
        ]);

        Currency::where('id', $setting->currency_id)->update(['default_currency' => false]);
        Currency::where('id', $currency)->update(['default_currency' => true]);

        Artisan::call('config:cache');
        Artisan::call('config:clear');

        return response()->json(['success' => true]);
    }


    //-------------- Get Pos Settings ---------------\\

    public function get_pos_Settings(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'pos_settings', Setting::class);

        $PosSetting = PosSetting::where('deleted_at', '=', null)->first();

        return response()->json([
            'pos_settings' => $PosSetting
        ], 200);
    }


    //-------------- Update Pos settings ---------------\\


    public function update_pos_settings(Request $request, $id)
    {
        $this->authorizeForUser($request->user('api'), 'pos_settings', Setting::class);

        request()->validate([
            'note_customer' => 'required',
        ]);

        PosSetting::whereId($id)->update([
            'note_customer'  => $request['note_customer'],
            'show_note'      => $request['show_note'],
            'show_barcode'   => $request['show_barcode'],
            'show_discount'  => $request['show_discount'],
            'show_customer'  => $request['show_customer'],
            'show_email'     => $request['show_email'],
            'show_phone'     => $request['show_phone'],
            'show_address'   => $request['show_address'],
            'is_printable'   => $request['is_printable'] == 'true' ? 1 : 0,
        ]);

        return response()->json(['success' => true]);
    }


    //-------------- Get All Settings ---------------\\

    public function getSettings(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'view', Setting::class);
        $is_admin = $this->isAdminUser($request->user('api'));

        $settings = Setting::where('deleted_at', '=', null)->first();
        if ($settings) {
            if ($settings->currency_id) {
                if (Currency::where('id', $settings->currency_id)->where('deleted_at', '=', null)->first()) {
                    $item['currency_id'] = $settings->currency_id;
                } else {
                    $item['currency_id'] = '';
                }
            } else {
                $item['currency_id'] = '';
            }

            if ($settings->client_id) {
                if (Client::where('id', $settings->client_id)->where('deleted_at', '=', null)->first()) {
                    $item['client_id'] = $settings->client_id;
                } else {
                    $item['client_id'] = '';
                }
            } else {
                $item['client_id'] = '';
            }

            if ($settings->warehouse_id) {
                if (Warehouse::where('id', $settings->warehouse_id)->where('deleted_at', '=', null)->first()) {
                    $item['warehouse_id'] = $settings->warehouse_id;
                } else {
                    $item['warehouse_id'] = '';
                }
            } else {
                $item['warehouse_id'] = '';
            }

            if ($settings->sms_gateway) {
                if (sms_gateway::where('id', $settings->sms_gateway)->where('deleted_at', '=', null)->first()) {
                    $item['sms_gateway'] = $settings->sms_gateway;
                } else {
                    $item['sms_gateway'] = '';
                }
            } else {
                $item['sms_gateway'] = '';
            }

            $item['id'] = $settings->id;
            $item['is_default_currency_set'] = $settings->is_default_currency_set;
            $item['email'] = $settings->email;
            $item['CompanyName'] = $settings->CompanyName;
            $item['CompanyPhone'] = $settings->CompanyPhone;
            $item['CompanyAdress'] = $settings->CompanyAdress;
            $item['logo'] = $settings->logo;
            $item['footer'] = $settings->footer;
            $item['developed_by'] = $settings->developed_by;
            $item['default_language'] = $settings->default_language;
            $item['is_invoice_footer'] = $settings->is_invoice_footer;
            $item['is_expiryDate_set'] = $settings->is_expiryDate_set;
            $item['invoice_footer'] = $settings->invoice_footer;
            $item['timezone'] = env('APP_TIMEZONE') == null ? 'UTC' : env('APP_TIMEZONE');

            $zones_array = array();
            $timestamp = time();
            foreach (timezone_identifiers_list() as $key => $zone) {
                date_default_timezone_set($zone);
                $zones_array[$key]['zone'] = $zone;
                $zones_array[$key]['diff_from_GMT'] = 'UTC/GMT ' . date('P', $timestamp);
                $zones_array[$key]['label'] = $zones_array[$key]['diff_from_GMT'] . ' - ' . $zones_array[$key]['zone'];
            }

            $Currencies = Currency::where('deleted_at', null)->get(['id', 'name']);
            $clients = client::where('deleted_at', '=', null)->get(['id', 'name']);
            $sms_gateway = sms_gateway::where('deleted_at', '=', null)->get(['id', 'title']);

            //get warehouses assigned to user
            $user_auth = auth()->user();
            if ($user_auth->is_all_warehouses) {
                $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
            } else {
                $warehouses_id = UserWarehouse::where('user_id', $user_auth->id)->pluck('warehouse_id')->toArray();
                if (empty($warehouses_id)) {
                    $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);
                } else {
                    $warehouses = Warehouse::where('deleted_at', '=', null)->whereIn('id', $warehouses_id)->get(['id', 'name']);
                }
            }

            return response()->json([
                'settings' => $item,
                'currencies' => $Currencies,
                'clients' => $clients,
                'warehouses' => $warehouses,
                'Warehouses' => $warehouses,
                'sms_gateway' => $sms_gateway,
                'zones_array' => $zones_array,
                'is_admin' => $is_admin,
            ], 200);
        } else {
            return response()->json(['statut' => 'error'], 500);
        }
    }


    //-------------- Clear_Cache ---------------\\

    public function Clear_Cache(Request $request)
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('route:clear');
    }

    //-------------- Migrate Fresh ---------------\\

    public function run_migrate_fresh(Request $request)
    {
        $user = $request->user('api');

        if (!$this->isAdminUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can run migrate:fresh.',
            ], 403);
        }

        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid password.',
            ], 422);
        }

        Artisan::call('migrate:fresh', [
            '--force' => true,
            '--schema-path' => database_path('schema/__do_not_load_schema__.sql'),
        ]);
        Artisan::call('db:seed', ['--force' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Database migrated and seeded successfully.',
        ], 200);
    }


    //-------------- Set Environment Value ---------------\\

    public function setEnvironmentValue(array $values)
    {
        $envFile = app()->environmentFilePath();
        $str = file_get_contents($envFile);
        $str .= "\r\n";
        if (count($values) > 0) {
            foreach ($values as $envKey => $envValue) {

                $keyPosition = strpos($str, "$envKey=");
                $endOfLinePosition = strpos($str, "\n", $keyPosition);
                $oldLine = substr($str, $keyPosition, $endOfLinePosition - $keyPosition);

                if (is_bool($keyPosition) && $keyPosition === false) {
                    // variable doesnot exist
                    $str .= "$envKey=$envValue";
                    $str .= "\r\n";
                } else {
                    // variable exist                    
                    $str = str_replace($oldLine, "$envKey=$envValue", $str);
                }
            }
        }

        $str = substr($str, 0, -1);
        if (!file_put_contents($envFile, $str)) {
            return false;
        }

        app()->loadEnvironmentFrom($envFile);

        return true;
    }

    public function set_default_currency()
    {
        $setting = Setting::where('deleted_at', null)->first();

        // Check if the setting record exists
        if ($setting) {
            // Set the is_default_currency_set attribute to true
            $setting->is_default_currency_set = true;

            // Save the updated setting
            $setting->save();

            return response()->json(['status' => 'success'], 200);
        } else {
            return response()->json(['status' => 'error'], 500);
        }
    }

    public function getCurrency()
    {
        $currencies = Currency::whereNull('deleted_at')->whereNotNull('rate')->get();

        $default_currency = Currency::where('default_currency', '=', true)->first();
        return response()->json(
            [
                'currencies' => $currencies,
                'default_currency' => $default_currency

            ],
            200

        );
    }

    public function getCurrencyCustomizer()
    {
        $currencies = Currency::whereNull('deleted_at')->whereNotIn('id', [1])->get();

        return response()->json(
            [
                'currencies' => $currencies,


            ],
            200

        );
    }

    // this function is whern user want to set rate to currecies in customizer
    public function createCurrencyChanger(Request $request)
    {

        foreach ($request->currencies as $currency) {
            if($currency['rate']==0){
                $currency['rate']=1;

            }
            $currency = Currency::whereId($currency['id'])->update([

                'rate' => $currency['rate'],
            ]);
        }


        return response()->json(['success' => true], 200);
    }

    public function clearCurrentRate()
    {
        $clearRecords = CurrencyConverter::truncate();
        if ($clearRecords) {

            return response()->json(['success' => true], 200);
        } else {
            return response()->json(['success' => false], 500);
        }
    }

    public function Expiry_date(Request $request)
    {
        $isExpiryDate = filter_var($request->is_expiry_date, FILTER_VALIDATE_BOOLEAN);
        // Assuming you have a "Setting" model for the "settings" table

     
        $setting = Setting::first();
        if ($setting) {
            $setting->update([
                'is_expiryDate_set' => $isExpiryDate,
            ]);
        }
        
        return response()->json(array('setting' => $setting));
    }
}
