<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\auth\authCotroller;
use App\Http\Controllers\Front\HomePageController;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
  return view('index');
    // return redirect('admin/dashboard');
});

//create test customer using get
Route::get('/createCustomer', [authCotroller::class, 'createCustomer']);

Route::get('/login', function () {
    return view('auth/signIn');
});

Route::get('/apiDocs', function () {
    return view('apiDocs');
});

Route::post('/login_user',[authCotroller::class,'loginUser']);

Route::get('/logout', function () {
   Auth::logout();
   return redirect('login');
});


Route::get('/createPayment/{url_token}', [HomePageController::class, 'createPayment']);
Route::post('pay-u-response',[HomePageController::class,'payUResponse'])->name('pay.u.response');
Route::get('pay-u-cancel',[HomePageController::class,'payUCancel'])->name('pay.u.cancel');

Route::get('/{vue_capture?}', function() {
    return view('index');
})->where('vue_capture', '[\/\w\.-]*');
