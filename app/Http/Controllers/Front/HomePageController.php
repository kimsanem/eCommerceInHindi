<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\HomeBanner;
use App\Models\OnlinePayment;
use App\Models\PayUPaymentDetail;
use App\Models\Pincode;
use App\Models\Product;
use App\Models\ProductAttr;
use App\Models\ProductAttribute;
use App\Models\Role;
use App\Models\Size;
use App\Models\TempUsers;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\UserCouponCart;
use App\Models\UserOrders;
use App\Models\UserOrdersDetails;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Validator;

class HomePageController extends Controller
{
  use ApiResponse;

  public function getCategoriesData()
  {
    $data['categories'] = Category::with('subcategories')->where('parent_category_id', Null)->get();
    return $this->success(['data' => $data], 'Successfully data fetched');
  }

  public function getHomeData()
  {
    $data = [];
    $data['banner'] = HomeBanner::get();
    $data['categories'] = Category::with('products:id,category_id,name,slug,image,item_code')->get();
    $data['brands'] = Brand::get();
    $data['products'] = Product::with('productAttributes')->select('id', 'category_id', 'image', 'name', 'slug', 'item_code')->get();
    return $this->success(['data' => $data], 'Successfully data fetched');
  }

  public function getCategoryData(Request $request)
  {

    $attribute        = $request->attribute;
    $brand            = $request->brand;
    $color            = $request->color;
    $size             = $request->size;
    $highPrice        = $request->highPrice;
    $lowPrice         = $request->lowPrice;
    $slug             = $request->slug;
    $category = Category::where('slug', $slug)->first();
    if (isset($category->id)) {
      // $products = Product::where('category_id', $category->id)->with('productAttributes')->select('id', 'name', 'slug', 'image', 'item_code')->paginate(10);
      $products = $this->getFilterProducts($category->id, $size, $color, $brand, $attribute, $lowPrice, $highPrice);
      if ($category->parent_category_id == Null || $category->parent_category_id == '') {
        // parent cat
        $categories = Category::where('parent_category_id', $category->id)->get();
      } else {
        // child cat
        $categories = Category::where('parent_category_id', $category->parent_category_id)->where('id', '!=', $category->id)->get();
      }
    } else {
      $category = Category::first();
      // $products = Product::where('category_id', $category->id)->with('productAttributes')->slect('id', 'name', 'slug', 'image', 'item_code')->paginate(10);
      if ($category->parent_category_id == Null || $category->parent_category_id == '') {
        // parent cat
        $categories = Category::where('parent_category_id', $category->id)->get();
      } else {
        // child cat
        $categories = Category::where('parent_category_id', $category->parent_category_id)->where('id', '!=', $category->id)->get();
      }
    }
    $lowPrice = ProductAttr::orderBy('price', 'asc')->pluck('price')->first();
    $highPrice = ProductAttr::orderBy('price', 'desc')->pluck('price')->first();
    $brands = Brand::get();
    $sizes = Size::get();
    $colors = Color::get();
    $attributes = CategoryAttribute::where('category_id', $category->id)->with('attribute')->get();
    return $this->success(['data' => get_defined_vars()], 'Successfully data fetched');
  }

  function getFilterProducts($category_id, $size, $color, $brand, $attribute, $lowPrice, $highPrice)
  {
    $products = Product::where('category_id', $category_id);

    if (sizeof($brand) > 0) {
      $products = $products->whereIn('brand_id', $brand);
    }

    if (sizeof($attribute) > 0) {
      $products = $products->withWhereHas('attribute', function ($q) use ($attribute) {
        $q->whereIn('attribute_value_id', $attribute);
      });
    }

    if (sizeof($size) > 0) {
      $products = $products->withWhereHas('productAttributes', function ($q) use ($size) {
        $q->whereIn('size_id', $size);
      });
    }

    if (sizeof($color) > 0) {
      $products = $products->withWhereHas('productAttributes', function ($q) use ($color) {
        $q->whereIn('color_id', $color);
      });
    }

    if ($lowPrice != '' && $lowPrice != null && $highPrice != '') {
      $products = $products->withWhereHas('productAttributes', function ($q) use ($lowPrice, $highPrice) {
        $q->whereBetween('price', [$lowPrice, $highPrice]);
      });
    }

    $products = $products->with('productAttributes')->select('id', 'name', 'slug', 'image', 'item_code')->paginate(10);
    return $products;
  }

  function getUserData(Request $request)
  {
    // prx($request->all());

    $token = $request->token;
    $checkUser = TempUsers::where('token', $token)->first();

    if (isset($checkUser->id)) {
      // token exist in DB
      $data['user_type'] = $checkUser->user_type;
      $data['token'] = $checkUser->token;

      if (checkTokenExpiryInMinutes($checkUser->updated_at, 60)) {
        // token has expire
        $token = generateRandomString();
        $checkUser->token = $token;
        $checkUser->updated_at = date('Y-m-d h:i:s a', time());
        $checkUser->save();

        $data['token'] = $token;
      } else {
        // token not expire
      }
    } else {
      // token not exist in DB

      $user_id = rand(11111, 99999);
      $token = generateRandomString();
      $time = date('Y-m-d h:i:s a', time());
      TempUsers::create([
        'user_id' => $user_id,
        'token' => $token,
        'created_at' => $time,
        'updated_at' => $time
      ]);

      $data['user_type'] = 2;
      $data['token'] = $token;
    }
    return $this->success(['data' => $data], 'Successfully data fetched');
  }

  public function getCartData(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'token'    => 'required|exists:temp_users,token',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $userToken = TempUsers::where('token', $request->token)->first();
      $data      =  Cart::where('user_id', $userToken->user_id)->with('products')->get();
      return $this->success(['data' => $data], 'Successfully data fetched');
    }
  }


  public function addToCart(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'token'         => 'required|exists:temp_users,token',
      'product_id'    => 'required|exists:products,id',
      'product_attr_id'    => 'required|exists:product_attrs,id',
      'qty'           => 'required|numeric|min:0|not_in:0',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $user = TempUsers::where('token', $request->token)->first();
      Cart::updateOrCreate(
        [
          'user_id' => $user->user_id,
          'product_id' => $request->product_id,
          'product_attr_id' => $request->product_attr_id
        ],
        [
          'user_id' => $user->user_id,
          'product_id' => $request->product_id,
          'product_attr_id' => $request->product_attr_id,
          'qty' => $request->qty,
          'user_type' => $user->user_type
        ]
      );
      return $this->success(['data' => ''], 'Successfully data fetched');
    }
  }

  public function removeCartData(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'token'         => 'required|exists:temp_users,token',
      'product_id'    => 'required|exists:products,id',
      'product_attr_id'    => 'required|exists:product_attrs,id',
      'qty'           => 'required|numeric|min:0|not_in:0',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $user = TempUsers::where('token', $request->token)->first();
      $cart = Cart::where([
        'user_id' => $user->user_id,
        'product_id' => $request->product_id,
        'product_attr_id' => $request->product_attr_id
      ])->first();

      if (isset($cart->id)) {
        $qty = $request->qty;
        if ($cart->qty == $qty) {
          $cart->delete();
        } elseif ($cart->qty > $qty) {
          $cart->qty -= $qty;
          $cart->save();
        } else {
          $cart->delete();
        }
      }
      return $this->success(['data' => ''], 'Successfully data fetched');
    }
  }

  public function getProductData($item_code = '', $slug = '')
  {
    $product = Product::where(['item_code' => $item_code, 'slug' => $slug])->first();
    if (isset($product->id)) {
      $data = Product::where(['item_code' => $item_code, 'slug' => $slug])->with('productAttributes')->first();
      $data['otherProducts'] = Product::where('category_id', $data->category_id)->with('productAttributes')->get();
      // $data['otherProducts'] = Product::where('category_id',$data->category_id )->where('id','!=',$data->id)->with('productAttributes')->get();
      // prx($data->toArray());
      return $this->success(['data' => $data], 'Successfully data fetched');
    } else {
      return $this->error('PRoduct Not Found', 400, []);
    }
  }

  public function addCoupon(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'coupon'         => 'required|exists:coupons,name',
    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $coupon = Coupon::where('name', $request->coupon)->first();
      $user = TempUsers::where('token', $request->token)->first();
      $couponName = $coupon->name;
      if ($coupon->minValue <= $request->cartTotal) {
        $couponValue = $coupon->value;
        if ($coupon->type == 1) {
          // coupon id of value type
          $cartotal = $request->cartTotal - $couponValue;
        } else {
          // coupon is of percentage type
          $couponValue = $couponValue / 100;
          $couponValue = $request->cartTotal * $couponValue;
          $cartotal  = $request->cartTotal - $couponValue;
        }

        UserCouponCart::updateOrCreate(
          ['user_id' => $user->user_id],
          ['user_id' => $user->user_id, 'coupon_id' => $coupon->id]
        );
        return $this->success(['data' => $cartotal, 'couponName' => $couponName], 'Successfully data fetched');
      } else {
        return $this->error('Coupon NOt found', 400, []);
      }
    }
  }

  public function removeCoupon(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'token'         => 'required|exists:temp_users,token',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $user = TempUsers::where('token', $request->token)->first();
      $couponUser = UserCouponCart::where('user_id', $user->user_id)->delete();
    }
    return $this->success([], 'Successfully data fetched');
  }

  public function getUserCoupon(Request $request)
  { {
      $validation = Validator::make($request->all(), [
        'token'         => 'required|exists:temp_users,token',

      ]);
      if ($validation->fails()) {
        return $this->error($validation->errors()->first(), 400, []);
      } else {
        $couponName = '';
        $user = TempUsers::where('token', $request->token)->first();
        $couponUser = UserCouponCart::where('user_id', $user->user_id)->first();

        if (isset($couponUser->id)) {
          $coupon = Coupon::where('id', $couponUser->coupon_id)->first();
          $couponName = $coupon->name;
          if ($coupon->minValue <= $request->cartTotal) {
            $couponValue = $coupon->value;
            if ($coupon->type == 1) {
              // coupon id of value type
              $cartotal = $request->cartTotal - $couponValue;
            } else {
              // coupon is of percentage type
              $couponValue = $couponValue / 100;
              $couponValue = $request->cartTotal * $couponValue;
              $cartotal  = $request->cartTotal - $couponValue;
            }
          } else {
            $cartotal  = $request->cartTotal;
          }
        } else {
          $cartotal  = $request->cartTotal;
        }
        return $this->success(['data' => $cartotal, 'couponName' => $couponName], 'Successfully data fetched');
      }
    }
  }

  public function getPincodeDetails(Request $request)
  {
    $validation = Validator::make($request->all(), [
      'token'         => 'required|exists:temp_users,token',
      'pincode'       => 'required|exists:pincodes,Pincode',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      $data = Pincode::where('Pincode', $request->pincode)->first();
      return $this->success(['data' => $data], 'Successfully data fetched');
    }
  }

  public function placeOrder(Request $request)
  {

    // return $this->success(['data' => ['']], 'Successfully data fetched');
    $validation = Validator::make($request->all(), [
      'token'         => 'required|exists:temp_users,token',
      'pincode'       => 'required|exists:pincodes,Pincode',
      'firstName'     => 'required|string|max:255',
      'lastName'     => 'required|string|max:255',
      'email'     => 'required|email|max:255',
      'country'     => 'required|string|max:255',
      'city'     => 'required|string|max:255',
      'state'     => 'required|string|max:255',
      'phone'     => 'required|numeric',

    ]);
    if ($validation->fails()) {
      return $this->error($validation->errors()->first(), 400, []);
    } else {
      // create USer
      $user = $this->createUser($request->all());
      // prx($user['id']);
      //  save address
      $address_id = $this->saveAddress($request->all(), $user['id']);

      // save Order

      $order = $this->saveOrder($request->all(), $user['id'], $address_id);
      $newData['order'] = $order;
      $newData['user'] = $user['token'];
      // DElete Old data
      $usertemp = TempUsers::where('token', $request->token)->first();
      Cart::where('user_id', $usertemp->user_id)->delete();
      UserCouponCart::where('user_id', $usertemp->user_id)->delete();
      $usertemp->update(['user_id' => $user['id'], 'user_type' => 1, 'token' => $user['token']]);

      return $this->success(['data' => [$newData]], 'Successfully data fetched');
    }
  }


  public function saveOrder($data, $user_id, $address_id)
  {
    $cart = $this->getOrderTotalValue($data);

    $order = UserOrders::create([
      'user_id' => $user_id,
      'address_id' => $address_id,
      'total_value' => $cart['carttotal'],
      'coupon' => $cart['couponName'],
      'payment_method' => $data['paymentMethod'],
      'shipping_service' => 'Standard'
    ]);
    $orderDetails = $this->saveOrderDetails($data, $user_id, $order->id);
    return $order->id;
  }

  public function saveOrderDetails($data, $user_id, $order_id)
  {
    $user = TempUsers::where('token', $data['token'])->first();
    $cart = Cart::where('user_id', $user->user_id)->get();
    $totalPrice = 0;
    foreach ($cart as $list) {
      $totalPrice = 0;
      $productAttr = ProductAttr::where('id', $list->product_attr_id)->first();
      $price = $productAttr->price * $list->qty;
      $totalPrice += $price;

      $orderDetails = UserOrdersDetails::create([
        'user_id' => $user_id,
        'order_id' => $order_id,
        'product_attr_id' => $list->product_attr_id,
        'total_value' => $totalPrice,
        'qty' => $list->qty
      ]);
    }
    return;
  }

  public function getOrderTotalValue($data)
  {
    $couponName = '';
    $user = TempUsers::where('token', $data['token'])->first();
    $couponUser = UserCouponCart::where('user_id', $user->user_id)->first();
    $totalCartValue = $this->totalCartValue($data);
    if (isset($couponUser->id)) {
      $coupon = Coupon::where('id', $couponUser->coupon_id)->first();
      $couponName = $coupon->name;
      if ($coupon->minValue <= $totalCartValue) {
        $couponValue = $coupon->value;
        if ($coupon->type == 1) {
          // coupon id of value type
          $cartotal = $totalCartValue - $couponValue;
        } else {
          // coupon is of percentage type
          $couponValue = $couponValue / 100;
          $couponValue = $totalCartValue * $couponValue;
          $cartotal  = $totalCartValue - $couponValue;
        }
      } else {
        $cartotal  = $totalCartValue;
      }
    } else {
      $cartotal  = $totalCartValue;
    }
    $data['carttotal'] = $cartotal;
    $data['couponName'] = $couponName;
    return $data;
  }

  public function totalCartValue($data)
  {
    $user = TempUsers::where('token', $data['token'])->first();
    $cart = Cart::where('user_id', $user->user_id)->get();
    $totalPrice = 0;
    foreach ($cart as $list) {
      $productAttr = ProductAttr::where('id', $list->product_attr_id)->first();
      $price = $productAttr->price * $list->qty;
      $totalPrice += $price;
    }
    return $totalPrice;
  }

  public function saveAddress($data, $user_id)
  {
    $pincode = Pincode::where('Pincode', $data['pincode'])->first();

    $userAddress = UserAddress::UpdateOrCreate(
      [
        'user_id' => $user_id,
        'pincode' => $pincode->Pincode,
        'city' => $pincode->City,
        'state' => $pincode->State,
        'address' => $data['address'],
        'country' => $data['country']
      ],
      [
        'user_id' => $user_id,
        'pincode' => $pincode->Pincode,
        'city' => $pincode->City,
        'state' => $pincode->State,
        'address' => $data['address'],
        'country' => $data['country']
      ]
    );

    return $userAddress->id;
  }

  public function createUser($data)
  {
    if(Auth::User()){
      $user = Auth::User();
    }else{
      $user = User::create([
        'name' => $data['firstName'] . ' ' . $data['lastName'],
        'password' => Hash::make('' . $data['firstName'] . '@123'),
        'email' => $data['email']
      ]);
  
      $customer = Role::where('slug', 'customer')->first();
  
      $user->roles()->attach($customer);
    }
    $user['token'] = $user->createToken('API Token')->plainTextToken;
    return $user;
  }


  public function makePaymentOnline(Request $request)
  {
    //  prx($request->all());
    $user = Auth::User();
    $order = UserOrders::where(['id' => $request->order_id, 'user_id' => $user->id])->first();
    if (!isset($order)) {
      return $this->error('Data not found', 'Oversmart');
    }
    $input = [];
    $input['name'] = $user->id;
    $input['email'] = $user->email;
    $input['amount'] = $order->total_value;
    $input['order_id'] = $order->id;
    $input['url_token'] = generateRandomString(30);

    OnlinePayment::create($input);
    $url = url('/createPayment/'.$input['url_token'].'');
    return $this->success(['data'=>$url],'Successfully');
  }

  public function createPayment($url)
  {
    // prx($url);
    // $user = Auth::User();
    // prx($user);
    $payment = OnlinePayment::where(['url_token'=>$url,'status'=>'pending'])->first();
    if(isset($payment->id)){
      $MERCHANT_KEY = env('PAYUMERCHANT_KEY_TEST');
        $SALT = env('PAYUSALT_TEST'); // TEST SALT
        // $SALT = env('PAYUSALT_TEST'); // TEST SALT
        $PAYU_BASE_URL = "https://test.payu.in";
 
        // $PAYU_BASE_URL = "https://secure.payu.in"; // PRODUCATIONs
        $name = $payment->name;
        $successURL = route('pay.u.response');
        $failURL = route('pay.u.cancel');
        $email = $payment->email;
        $amount = $payment->amount;
        $productinfo = 'CodeWinthVineetMaaans';
 
        $action = '';
        $txnid = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
        $input['payment_id'] = $txnid;
        $payment->transaction_id = $txnid;
        $payment->save();
        $posted = array();
 
        $posted = array(
            'key' => $MERCHANT_KEY,
            'txnid' => $txnid,
            'amount' => $amount,
            'firstname' => $name,
            'email' => $email,
            'productinfo' => $productinfo,
            'surl' => $successURL,
            'furl' => $failURL,
        );
 
        if (empty($posted['txnid'])) {
            $txnid = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
        } else {
            $txnid = $posted['txnid'];
        }
 
        $hash = '';
        $hashSequence = "key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5|udf6|udf7|udf8|udf9|udf10";
 
        if (empty($posted['hash']) && sizeof($posted) > 0) {
            $hashVarsSeq = explode('|', $hashSequence);
            $hash_string = '';
            foreach ($hashVarsSeq as $hash_var) {
                $hash_string .= isset($posted[$hash_var]) ? $posted[$hash_var] : '';
                $hash_string .= '|';
            }
            $hash_string .= $SALT;
 
            $hash = strtolower(hash('sha512', $hash_string));
            $action = $PAYU_BASE_URL . '/_payment';
        } elseif (!empty($posted['hash'])) {
            $hash = $posted['hash'];
            $action = $PAYU_BASE_URL . '/_payment';
        }
        return view('createPayment',compact('action','hash','MERCHANT_KEY','txnid','successURL','failURL','name','email','amount','productinfo'));
    
    }else{
      // No payment found
      echo"Data not found";
    }
  }


  public function payUResponse(Request $request)
  {
      // echo"<pre>";print_r($request->all());die();
      $txnId = $request['txnid'];
      $checkpayment = $this->checkPayuPayment($txnId);
      // prx($txnId);
      if(isset($checkpayment->status) && $checkpayment->status == 1 && isset($checkpayment->transaction_details) && isset($checkpayment->transaction_details->$txnId) && $checkpayment->transaction_details->$txnId->status == 'success')
     
      {
        $onlinePay = OnlinePayment::where(['transaction_id'=>$txnId,'status'=>'pending'])->first();
        if(isset($onlinePay->id)){
          $onlinePay->status = 'success';
          $onlinePay->save();
          $data = $request->all();
          $data['online_payment_id']=$onlinePay->id;
          // prx($data);
          PayUPaymentDetail::Create($data);
          // redirect to success page
          return redirect('/showPaymentThankyou/success/'.$txnId.'');
          
        }else{
          // error
          return redirect('/showPaymentThankyou/failed/'.$txnId.'');
        }
      }
      dd('Payment Successfully Done');
  }
public function checkPayuPayment($txnid)
  {
   // $merchantKey = env('PAYUMERCHANT_KEY');
   $merchantKey = env('PAYUMERCHANT_KEY_TEST');
   // $salt = env('PAYUSALT'); // TEST SALT
   $salt = env('PAYUSALT_TEST'); // TEST SALT
      // $merchantKey = env('PAYUMERCHANT_KEY');
      // $salt = env('PAYUSALT');
      $command = "verify_payment";
      $txnId = $txnid;

      // Generate hash
      $hashString = $merchantKey . "|" . $command . "|" . $txnId . "|" . $salt;
      $hash = hash('sha512', $hashString);

      // Prepare API request
      $postData = [
          "key" => $merchantKey,
          "command" => $command,
          "var1" => $txnId,
          "hash" => $hash,
      ];

      $url = "https://test.payu.in/merchant/postservice.php?form=2"; //test
      // $url = "https://info.payu.in/merchant/postservice.php?form=2";

      // cURL request
      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      $response = curl_exec($ch);
      curl_close($ch);

      // Parse response
      $response = json_decode($response);
      // prx($response);
      return $response;
  }

  public function payUCancel(Request $request)
  {
    return redirect('/showPaymentThankyou/failed/000000');
  }

  public function getMyOrders(Request $request)
  {
    $data = UserOrders::where('user_id',Auth::User()->id)->with('address')->get();
    return $this->success(['data'=>$data],'Successfully');
  }

  public function myOrdersDetails(Request $request)
  {
    $checData = UserOrders::where(['user_id'=>Auth::User()->id,'id'=>$request->order_id])->first();
    // prx($checData);
    if(isset($checData)){
      $data = UserOrders::where(['user_id'=>Auth::User()->id,'id'=>$request->order_id])->with('order_details')->get();
    //  prx($data);
      return $this->success(['data'=>$data],'Successfully');
    }else{
      // error
    }
  }
}
