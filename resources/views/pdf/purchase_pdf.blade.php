<!DOCTYPE html>


<html lang="en">
   <head>
      <meta charset="utf-8">
      <title>Purchase _{{$purchase['Ref']}}</title>
      {{-- <link rel="stylesheet" href="{{ public_path('/css/pdf_style.css')}}" media="all" /> --}}

      <style>
         @page {
             margin: 0cm 0cm;
         }
 
        
         body {
             background-size: cover;
             background-repeat: no-repeat;
             padding: 10px 25px 0px 25px;
             height: 100%;
             position: relative;
             margin: 0 auto;
             color: black;
             font-size: 14px;
             font-family: 'dejavu sans', sans-serif;
 
         }
 
         .clearfix:after {
             content: "";
             display: table;
             clear: both;
         }
         
         a {
             color: #0087C3;
             text-decoration: none;
         }
 
         
         #total table{
             /* text-align: right; */
             margin-left:100%; 
             width: 400px !important;
             font-size: 18px;
             font-weight: 700;
             text-align: left;
             padding: 20px !important;
         }
         #comp {
             font-size: 15px;
             color: black;
             font-weight: 600;
         }
 
 
       
 
         #total table {
             border-collapse: collapse;
             border-spacing: 0;
             margin-bottom: 20px;
         }
 
         #total table td {
             background: #EEEEEE;
             padding: 10px;
             line-height: 5px;
         }
 
         /* #total table th {
         } */
         
         #total table th {
             color: #fff;
             /* font-size: 15px; */
             font-weight: bold;
             background: darkturquoise;
             padding: 20px !important;
             border-bottom: 1px solid #FFFFFF;
 
         }
 
     /* #total table tr{
         padding: 10px;
     } */
 
         /* #total table tr:last-child {
             border-top: 2px solid;
         } */
 
         #Title-heading {
             float: right;
             margin-right: 160px;
             margin-top: 40px;
             padding-left: 6px;
             min-height: 90px;
             font-size: 85%;
             font-size: 22px;
             color: #8A2BE2;
             font-weight: 900;
             text-align: center;
             position: relative;
             top: 0%;
           
             display: inline-block;
         }
 
         #logo {
             float: left;
             margin-top: 8px;
             width: 280px;
         }
 
         #logo img {
             height: 70px;
             width: 70px;
         }
 
         #company {
 
             /* float: right;
             float: right; */
             /* padding-left: 6px; */
             min-height: 90px;
             font-size: 85%;
             /* padding: 1.5%; */
             text-align: right;
         }
 
         .name {
             font-size: 22px;
         }
 
         #client .to {
             color: cornflowerblue;
             font-size: 22px;
         }
 
         h2.name {
             font-size: 1.4em;
             font-weight: normal;
             margin: 0;
             background: darkturquoise;
         }
 
         #invoice table {
             width: 100%;
             border-collapse: collapse;
             border-spacing: 0;
             margin-bottom: 20px;
         }
 
         #invoice table td {
             padding: 14px;
             background: #EEEEEE;
             line-height: 25px;
         }
 
         #invoice table th {
             padding: 6px;
             border-bottom: 1px solid #FFFFFF;
             background: blueviolet;
             color: #fff;
             font-size: 13px;
             font-weight: bold;
         }
 
         #client table {
             width: 100%;
             border-collapse: collapse;
             border-spacing: 0;
             margin-bottom: 20px;
         }
 
         #client table td {
             padding: 14px;
             background: #EEEEEE;
             line-height: 25px;
         }
 
        
 
         #client table th {
             padding: 6px;
             background: blueviolet;
             color: #fff;
             font-size: 13px;
             font-weight: bold;
         }
 
         #client {
             padding: 0 !important;
             float: left;
             width: 50%;
             min-height: 90px;
             font-size: 85%;
         }
 
         #invoice {
             margin-right: 0px;
             width: 40%;
             float: right;
             padding-left: 6px;
             min-height: 90px;
             font-size: 85%;
             padding: 0%;
         }
 
         #invoice h1 {
             color: #0087C3;
             font-size: 16px;
             line-height: 1em;
             font-weight: normal;
             margin: 0 0 10px 0;
         }
 
         #invoice .to {
             color: cornflowerblue;
         }
 
         #invoice .date {
             font-size: 1.1em;
             color: #777777;
         }
 
         #details_inv table {
             width: 100%;
             border-collapse: collapse;
             border-spacing: 0;
             margin-bottom: 20px;
         }
 
         #details_inv table td {
             padding: 6px;
             background: #EEEEEE;
             text-align: left;
         }
 
         #details_inv table th {
             padding: 6px;
             text-align: left;
             border-bottom: 1px solid #FFFFFF;
             color: #fff;
             background: blueviolet;
             color: #fff;
             font-size: 13px;
             font-weight: bold;
         }
 
         #details_inv table td {
             text-align: left;
         }
 
         #details_inv table td h3 {
             color: #57B223;
             font-size: 1.2em;
             font-weight: normal;
             margin: 0 0 0.2em 0;
         }
 
         #details_inv table .no {
             color: #FFFFFF;
             font-size: 1.6em;
             background: #57B223;
         }
 
         #details_inv table .Ref {
             text-align: left;
             font-size: 16px !important;
         }
 
         #details_inv table .Payment {
             text-align: right;
             font-size: 16px !important;
         }
 
         #details_inv table .mode {
             text-align: center;
             font-size: 16px !important;
         }
 
         #details_inv table td.unit,
         #details_inv table td.qty,
         #details_inv table td.total {
             font-size: 1.2em;
         }
 
         #details_inv table tbody tr:last-child td {
             border: none;
         }
 
         #details_inv table tfoot td {
             padding: 10px 20px;
             background: #FFFFFF;
             border-bottom: none;
             font-size: 1.2em;
             white-space: nowrap;
             border-top: 1px solid #AAAAAA;
         }
 
         #details_inv table tfoot tr:first-child td {
             border-top: none;
         }
 
         #details_inv table tfoot tr:last-child td {
             color: #57B223;
             font-size: 1.4em;
             border-top: 1px solid #57B223;
         }
 
         #details_inv table tfoot tr td:first-child {
             border: none;
         }
 
         #thanks {
             font-size: 2em;
             margin-bottom: 50px;
             margin-top: 228px;
         }
 
         #signature {
             color: #777777;
             width: 100%;
             height: 30px;
             position: absolute;
             bottom: 30;
             padding: 8px 0;
             text-align: center;
         }
 
         #notices {
             padding-left: 6px;
             border-left: 6px solid #0087C3;
         }
 
         #notices .notice {
             font-size: 1.2em;
         }
 
         footer {
             color: #777777;
             width: 100%;
             height: 30px;
             position: absolute;
             bottom: 0;
             border-top: 1px solid #AAAAAA;
             padding: 8px 0;
             text-align: center;
         }
 
         #paiment {
             border: 2px solid;
             padding: 24px;
             width: 659px;
         }
 
         .clearfix , #details_inv , #total{
             margin: 20px;
         }
 
        
        
         #total table td{
             padding: 20px;
            
         }
 
         /* .details_inv , .total{
             margin: 20px;
         } */
 
     </style>
   </head>

   <body>
      <header class="clearfix">
         <table style="width: 100%">
            <tr>
               <td style="width: 33%;" >
                  <div id="logo">
                  <img width="150px" src="{{public_path('/images/'.$setting['logo'])}}">
                  </div>
               
               </td>
               <td style="width: 33%; " >
               
                  <div id="Title-heading">
                      Purchase  : {{$purchase['Ref']}}
                  </div>
               </td>
               <td style="width: 33%;text-align:right" >
               
                  <div id="company">
                     <div><strong> Date: </strong>{{$purchase['date']}}</div>
                     <div><strong> Number: </strong> {{$purchase['Ref']}}</div>
                     <div><strong> Status: </strong> {{$purchase['statut']}}</div>
                     <div><strong> Payment Status: </strong> {{$purchase['payment_status']}}</div>
                  </div>
               </td>
               
            </tr>
         
         
         </table>
         </div>
      </header>
      <main>
         <div id="details" class="clearfix">
            <div id="client">
               <table class="table-sm">
                  <thead>
                     <tr>
                        <th class="desc">Supplier Info</th>
                     </tr>
                  </thead>
                  <tbody>
                     <tr>
                        <td>
                           <div><strong>Full Name :</strong> {{$purchase['supplier_name']}}</div>
                           <div><strong>Phone :</strong> {{$purchase['supplier_phone']}}</div>
                           <div><strong>Address :</strong>   {{$purchase['supplier_adr']}}</div>
                           <div><strong>Email :</strong>  {{$purchase['supplier_email']}}</div>
                           @if($purchase['supplier_tax'])<div><strong>Tax Number :</strong>  {{$purchase['supplier_tax']}}</div>@endif
                        </td>
                     </tr>
                  </tbody>
               </table>
            </div>
            <div id="invoice">
               <table class="table-sm">
                  <thead>
                     <tr>
                        <th class="desc">Company Info</th>
                     </tr>
                  </thead>
                  <tbody>
                     <tr>
                        <td>
                           <div id="comp">{{$setting['CompanyName']}}</div>
                           <div><strong>Address :</strong>  {{$setting['CompanyAdress']}}</div>
                           <div><strong>Phone :</strong>  {{$setting['CompanyPhone']}}</div>
                           <div><strong>Email :</strong>  {{$setting['email']}}</div>
                        </td>
                     </tr>
                  </tbody>
               </table>
            </div>
         </div>
         <div id="details_inv">
            <table class="table-sm">
               <thead>
                  <tr>
                     <th>PRODUCT</th>
                     <th>UNIT COST</th>
                     <th>QUANTITY</th>
                     <th>DISCOUNT</th>
                     {{-- <th>TAX</th> --}}
                     <th>TOTAL</th>
                  </tr>
               </thead>
               <tbody>
                  @foreach ($details as $detail)    
                  <tr>
                     <td>
                        <span>{{$detail['code']}} ({{$detail['name']}})</span>
                           @if($detail['is_imei'] && $detail['imei_number'] !==null)
                              <p>IMEI/SN : {{$detail['imei_number']}}</p>
                           @endif
                     </td>
                     <td>{{$detail['cost']}} {{ $detail['symbol'] }} </td>
                     <td>{{$detail['quantity']}}/{{$detail['unit_purchase']}}</td>
                     <td>{{$detail['DiscountNet']}} </td>
                     {{-- <td>{{$detail['taxe']}} </td> --}}
                     <td>{{$detail['total']}}  {{ $detail['symbol'] }} </td>
                  </tr>
                  @endforeach
               </tbody>
            </table>
         </div>
         <div id="total">
            <table>
               <tr>
                  <td>Order Tax</td>
                  <td>{{$purchase['TaxNet']}} </td>
               </tr>
               <tr>
                  <td>Discount</td>
                  <td>{{$purchase['discount']}} </td>
               </tr>
               <tr>
                  <td>Shipping</td>
                  <td>{{$purchase['shipping']}} </td>
               </tr>
               <tr>
                  <td>Total</td>
                  <td>{{$symbol}} {{$purchase['GrandTotal']}} </td>
               </tr>

               <tr>
                  <td>Paid Amount</td>
                  <td>{{$symbol}} {{$purchase['paid_amount']}} </td>
               </tr>

               <tr>
                  <td>Due</td>
                  <td>{{$symbol}} {{$purchase['due']}} </td>
               </tr>
            </table>
         </div>
         <div id="signature">
            @if($setting['is_invoice_footer'] && $setting['invoice_footer'] !==null)
               <p>{{$setting['invoice_footer']}}</p>
            @endif
         </div>
      </main>
   </body>
</html>