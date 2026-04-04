<?php

namespace App\Http\Controllers;

use App\Models\SystemBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class BillController extends Controller
{
    public function index()
    {
        $bill_images = SystemBill::all();
        return response()->json(['bill_images' => $bill_images]);
    }

    public function store(Request $request)
    {
        if ($request->imagesID && $request->imagesID != 'null') {
            $system_bill = SystemBill::Find($request->imagesID);
        } else {
            $system_bill = new SystemBill();
        }


        if ($request->file('headerImage')) {
            // Remove existing header images from storage disk
            $headerImageDirectory = storage_path('app/public/images/headers');
            if (!is_dir($headerImageDirectory)) {
                @mkdir($headerImageDirectory, 0755, true);
            }
            File::cleanDirectory($headerImageDirectory);

            $headerImage = $request->file('headerImage');
            $headerImageName = 'header_' . time() . '.' . $headerImage->getClientOriginalExtension();

            // Move the uploaded header image to storage with the modified name
            $headerImage->move($headerImageDirectory, $headerImageName);



            // Now, $headerImageName contains the new filename, such as 'header_1627797645.jpg'
            $system_bill->header_image = $headerImageName;
        }

        if ($request->file('footerImage')) {
            // Remove existing footer images from storage disk
            $footerImageDirectory = storage_path('app/public/images/footers');
            if (!is_dir($footerImageDirectory)) {
                @mkdir($footerImageDirectory, 0755, true);
            }
            File::cleanDirectory($footerImageDirectory);

            $footerImage = $request->file('footerImage');
            $footerImageName = 'footer_' . time() . '.' . $footerImage->getClientOriginalExtension();

            // Move the uploaded footer image to storage with the modified name
            $footerImage->move($footerImageDirectory, $footerImageName);

            $system_bill->footer_image = $footerImageName;
        }

        $system_bill->save();
        return response()->json(['message' => 'Images uploaded and stored successfully.'], 200);
    }

    public function updateBill(Request $request)
    {
        if ($request->id && $request->id != 'null') {
            $system_bill = SystemBill::find($request->id);
        } else {
            $system_bill = new SystemBill();
        }
        if ($request->bill_type == 1) {
            // SystemBill::where('id', $request->id)->update(['bill_type', true]);
            $system_bill->bill_type = 1;

        }
        else if($request->bill_type == 2){
            $system_bill->bill_type = 2;
        }
        else if($request->bill_type == 3){
            $system_bill->bill_type = 3;
        } else {
            $system_bill->bill_type=0;

        }
        $system_bill->save();
            return response()->json(['message' => 'Bill updated successfully.'], 200);
    }

    public function deleteBill(Request $request){
        if ($request->id && $request->id != 'null') {
            $system_bill = SystemBill::find($request->id);
            
            $system_bill->header_image = null;
            $system_bill->footer_image = null;
            $footerImageDirectory = storage_path('app/public/images/footers');
            $headerImageDirectory = storage_path('app/public/images/headers');
            if (!is_dir($footerImageDirectory)) {
                @mkdir($footerImageDirectory, 0755, true);
            }
            if (!is_dir($headerImageDirectory)) {
                @mkdir($headerImageDirectory, 0755, true);
            }
            File::cleanDirectory($footerImageDirectory);
            File::cleanDirectory($headerImageDirectory);
            $system_bill->save();
                return response()->json(['message' => 'Bill images Deleted successfully.'], 200);
       
        }
        else{
            return response()->json(['message' => 'Bill images not exist'], 200);


        }

    }
}



        // DB::beginTransaction();
        // try {
        //     SystemBill::truncate();
    
        //     $system_bill = new SystemBill();
    
        //     if ($request->file('headerImage')) {
        //           // Remove existing header images
        //         $headerImageDirectory = public_path('images/headers');
        //         File::cleanDirectory($headerImageDirectory);
    
        //         $headerImage = $request->file('headerImage');
        //         $headerImageName = 'header_' . time() . '.' . $headerImage->getClientOriginalExtension();
        
        //         // Move the uploaded header image to the public folder with the modified name
        //         $headerImage->move(public_path('images/headers'), $headerImageName);
    
        
        
        //         // Now, $headerImageName contains the new filename, such as 'header_1627797645.jpg'
        //         $system_bill->header_image = $headerImageName;
        //     }
        
        //     if ($request->file('footerImage')) {
        //             // Remove existing footer images
        //         $footerImageDirectory = public_path('images/footers');
        //         File::cleanDirectory($footerImageDirectory);
    
        //         $footerImage = $request->file('footerImage');
        //         $footerImageName = 'footer_' . time() . '.' . $footerImage->getClientOriginalExtension();
        
        //         // Move the uploaded footer image to the public folder with the modified name
        //         $footerImage->move(public_path('images/footers'), $footerImageName);
    
        //         $system_bill->footer_image = $footerImageName;
    
        
        //     }
        //     $system_bill->save();
        //     DB::commit();
        //     return response()->json(['message' => 'Images uploaded and stored successfully.'], 200);
        // } catch (\Throwable $th) {
        //     DB::rollBack();
        // }

    
        // Your additional processing logic here...
