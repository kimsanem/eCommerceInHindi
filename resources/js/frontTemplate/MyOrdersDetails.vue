<template>
    <Layout>
        <!-- main-area -->

        <template v-slot:content="slotProps">

            <!-- main-area -->
            <main>
                <section class="breadcrumb-area breadcrumb-bg" data-background="img/bg/breadcrumb_bg03.jpg">
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <div class="breadcrumb-content">
                                    <h2>Order Page</h2>
                                    <nav aria-label="breadcrumb">
                                        <ol class="breadcrumb">
                                            <li class="breadcrumb-item"><a href="index.html">Home</a></li>
                                            <li class="breadcrumb-item active" aria-current="page">Order</li>
                                        </ol>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <!-- breadcrumb-area-end -->

                <!-- cart-area -->
                <div class="cart-area pt-100 pb-100">
                <div class="container">
                    <div class="row">
                        <div class="col-12">
                            <div class="cart-wrapper">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                            <tr>
                                                <th class="product-thumbnail"></th>
                                                <th class="product-name">Product</th>
                                                <th class="product-price">Price</th>
                                                <th class="product-quantity">QUANTITY</th>
                                                <th class="product-subtotal">SUBTOTAL</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for=" item in order_details" :key="item.id">
                                                <td class="product-thumbnail"><a href="shop-details.html"><img :src=" item.product_attr[0].products[0].image" alt=""></a></td>
                                                <td class="product-name">
                                                    <h4>{{ item.product_attr[0].products[0].name }}</h4>
                                                </td>
                                                <td class="product-price">Rs {{ item.product_attr[0].price }}</td>
                                                <td class="product-quantity">
                                                    <div class="cart-plus-minus">
                                                        <form action="#" class="num-block">
                                                            <input type="text" class="in-num" :value="item.qty" readonly="">
                                                           
                                                        </form>
                                                    </div>
                                                </td>
                                                <td class="product-subtotal"><span>Rs {{ item.total_value  }}</span></td>
                                               
                                            </tr>
                                           
                                        </tbody>
                                    </table>
                                </div>
                                
                            </div>
                            <div class="cart-total pt-95">
                                <h3 class="title">CART TOTALS</h3>
                                <div class="shop-cart-widget">
                                    <form action="#">
                                        <ul>
                                            <li class="sub-total"><span>SUBTOTsAL</span> Rs{{ order.total_value }}</li>
                                            <li>
                                                <span>SHIPPING</span>
                                                <div class="shop-check-wrap">
                                                   
                                                    <a href="#" class="calculate">{{ order.shipping_service }}</a>
                                                </div>
                                            </li>
                                            <li class="cart-total-amount"><span>Payment Method</span> <span class="amount">{{ order.payment_method }}</span></li>
                                            <li class="cart-total-amount"><span>TOTAL</span> <span class="amount">Rs{{ order.total_value }}</span></li>
                                        </ul>
                                        <!-- <router-link :to="'/checkout'" class="btn">PROCEED TO CHECKOUT</router-link> -->
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            </main>
            <!-- main-area-end -->

        </template>
    </Layout>
</template>
<script>
import Layout from './Layout.vue'
import axios from 'axios';
import getUrlList from '../provider.js';
import { useRoute } from 'vue-router';

export default {
    name: 'MyOrdersDetails',
    components: {
        Layout
    },
    data() {
        return {
            token: false,
            order:[],
            order_details:[],
            order_id:'',
            user_info: {
                'user_id': '',
                'auth': false
            },
        }
    },
    mounted() {
        this.getUser(),
        this.getMyOrdersDetails()
    },
    methods: {

        async getMyOrdersDetails() {
            try {
                this.order_id = this.$route.params.order_id;
                if(this.order_id!== ''){
                    let data = await axios.post(getUrlList().myOrdersDetails,
                    {
                        "token": this.user_info.user_id,
                        "auth": this.user_info.auth,
                        "order_id":this.order_id
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.user_info.user_id}`
                        }
                    }
                );
                // console.log(data);
                if(data.status == 200 && data.data.data.data.length > 0){
                    this.order = data.data.data.data[0];
                    this.order_details = data.data.data.data[0].order_details;
                    console.log(this.order);
                }else{
                    console.log('No Data fousnd');
                }
                }
                // if(data.status == )
            } catch (error) {
                console.log(error);
            }
        },

        async getUser() {

            if (localStorage.getItem('user_info')) {
                // user set into local storage
                var user = localStorage.getItem('user_info');
                var testUser = JSON.parse(user);
                this.user_info.user_id = testUser.user_id;
                this.getUserData();
            } else {
                // user not set to localStorage
                this.getUserData();
            }
        },
        async getUserData() {
            try {
                let data = await axios.post(getUrlList().getUserData,
                    {
                        'token': this.user_info.user_id,
                    });
                if (data.status == 200) {
                    if (data.data.data.data.user_type == 1) {
                        // Auth USer
                        this.user_info.auth = true;
                        this.user_info.user_id = data.data.data.data.token;
                        localStorage.setItem('user_info', JSON.stringify(this.user_info));
                    } else {
                        // Not Auth USer
                        this.user_info.auth = false;
                        this.user_info.user_id = data.data.data.data.token;
                        localStorage.setItem('user_info', JSON.stringify(this.user_info));
                    }
                } else {
                    console.log('Data Not found');
                }
            } catch (error) {

            }
        },

        async updateUser(user_id) {

            this.user_info.auth = true;
            this.user_info.user_id = user_id;
            localStorage.setItem('user_info', JSON.stringify(this.user_info));


        },
    }
}
</script>
