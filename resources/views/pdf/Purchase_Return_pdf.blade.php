<!DOCTYPE html>
<html lang="en">
   <head>
      <meta charset="utf-8">
      <title>Return _{{$return_purchase['Ref']}}</title>
      <style>
         @page { margin: 20px 24px; }

         body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 0;
            padding: 0;
         }

         table {
            width: 100%;
            border-collapse: collapse;
         }

         th,
         td {
            border: 1px solid #d9d9d9;
            padding: 7px;
            vertical-align: top;
         }

         .no-border td {
            border: none;
            padding: 0;
         }

         .section-title {
            background: #5b2c83;
            color: #fff;
            font-weight: 700;
         }

         .brand {
            font-size: 22px;
            color: #5b2c83;
            font-weight: 700;
            text-align: center;
         }

         .header-box div {
            margin: 0 0 2px 0;
         }

         .center { text-align: center; }
         .right { text-align: right; }
         .mt-12 { margin-top: 12px; }

         .summary {
            width: 45%;
            margin-left: auto;
         }

         .summary td:first-child {
            background: #f5f5f5;
            font-weight: 600;
            width: 60%;
         }

         .summary td:last-child {
            text-align: right;
            width: 40%;
         }

         .imei {
            margin-top: 4px;
            font-size: 11px;
            color: #333;
         }

         .footer {
            margin-top: 20px;
            text-align: center;
            color: #666;
            font-size: 11px;
         }
      </style>
   </head>

   <body style="font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; margin: 0; padding: 0;">
      <table class="no-border" style="width:100%; border-collapse:collapse; margin-bottom:12px;">
         <tr>
            <td style="width:20%; border:none; padding:0;">
               @if(!empty($setting['logo']))
                  <img src="{{ public_path('/images/'.$setting['logo']) }}" alt="logo" style="width: 70px; height: 70px;">
               @endif
            </td>
            <td style="width:40%; border:none; padding:0; text-align:center;">
               <div style="font-size:22px; color:#5b2c83; font-weight:700; text-align:center;">Return : {{$return_purchase['Ref']}}</div>
            </td>
            <td style="width:40%; border:none; padding:0;">
               <div><strong>Date:</strong> {{$return_purchase['date']}}</div>
               <div><strong>Number:</strong> {{$return_purchase['Ref']}}</div>
               <div><strong>Purchase Ref:</strong> {{$return_purchase['purchase_ref']}}</div>
               <div><strong>Status:</strong> {{$return_purchase['statut']}}</div>
               <div><strong>Payment Status:</strong> {{$return_purchase['payment_status']}}</div>
            </td>
         </tr>
      </table>

      <table class="mt-12" border="1" cellspacing="0" cellpadding="7" style="width:100%; border-collapse:collapse; margin-top:12px;">
         <thead>
            <tr>
               <th bgcolor="#5b2c83" style="width:50%; color:#ffffff; font-weight:700; text-align:left;">Supplier Info</th>
               <th bgcolor="#5b2c83" style="width:50%; color:#ffffff; font-weight:700; text-align:left;">Company Info</th>
            </tr>
         </thead>
         <tbody>
            <tr>
               <td style="vertical-align:top;">
                  <div><strong>Full Name :</strong> {{$return_purchase['supplier_name']}}</div>
                  <div><strong>Phone :</strong> {{$return_purchase['supplier_phone']}}</div>
                  <div><strong>Email :</strong> {{$return_purchase['supplier_email']}}</div>
                  <div><strong>Address :</strong> {{$return_purchase['supplier_adr']}}</div>
                  @if($return_purchase['supplier_tax'])
                     <div><strong>Tax Number :</strong> {{$return_purchase['supplier_tax']}}</div>
                  @endif
               </td>
               <td style="vertical-align:top;">
                  <div><strong>{{$setting['CompanyName']}}</strong></div>
                  <div><strong>Phone :</strong> {{$setting['CompanyPhone']}}</div>
                  <div><strong>Email :</strong> {{$setting['email']}}</div>
                  <div><strong>Address :</strong> {{$setting['CompanyAdress']}}</div>
               </td>
            </tr>
         </tbody>
      </table>

      <table class="mt-12" border="1" cellspacing="0" cellpadding="7" style="width:100%; border-collapse:collapse; margin-top:12px;">
         <thead>
            <tr>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">PRODUCT</th>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">UNIT COST</th>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">QUANTITY</th>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">DISCOUNT</th>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">TAX</th>
               <th bgcolor="#5b2c83" style="color:#ffffff; font-weight:700; text-align:left;">TOTAL</th>
            </tr>
         </thead>
         <tbody>
            @foreach ($details as $detail)
               <tr>
                  <td style="vertical-align:top;">
                     <span>{{$detail['code']}} ({{$detail['name']}})</span>
                     @if($detail['is_imei'] && $detail['imei_number'] !== null)
                        <div class="imei">IMEI/SN : {{$detail['imei_number']}}</div>
                     @endif
                  </td>
                  <td style="text-align:right;">{{$detail['cost']}}</td>
                  <td style="text-align:right;">{{$detail['quantity']}}/{{$detail['unit_purchase']}}</td>
                  <td style="text-align:right;">{{$detail['DiscountNet']}}</td>
                  <td style="text-align:right;">{{$detail['taxe']}}</td>
                  <td style="text-align:right;">{{$detail['total']}}</td>
               </tr>
            @endforeach
         </tbody>
      </table>

      <table class="summary mt-12" border="1" cellspacing="0" cellpadding="7" style="width:45%; border-collapse:collapse; margin-top:12px; margin-left:auto;">
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Order Tax</td>
            <td style="text-align:right;">{{$return_purchase['TaxNet']}}</td>
         </tr>
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Discount</td>
            <td style="text-align:right;">{{$return_purchase['discount']}}</td>
         </tr>
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Shipping</td>
            <td style="text-align:right;">{{$return_purchase['shipping']}}</td>
         </tr>
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Total</td>
            <td style="text-align:right;">{{$symbol}} {{$return_purchase['GrandTotal']}}</td>
         </tr>
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Paid Amount</td>
            <td style="text-align:right;">{{$symbol}} {{$return_purchase['paid_amount']}}</td>
         </tr>
         <tr>
            <td style="background:#f5f5f5; font-weight:600;">Due</td>
            <td style="text-align:right;">{{$symbol}} {{$return_purchase['due']}}</td>
         </tr>
      </table>

      @if($setting['is_invoice_footer'] && $setting['invoice_footer'] !== null)
         <div class="footer">{{$setting['invoice_footer']}}</div>
      @endif
   </body>
</html>
