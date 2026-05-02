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
                                                   <a>
                                                    <th class="product-name">Order ID</th>
                                                    <th class="product-price">Adssdress</th>
                                                    <th class="product-quantity">Payment method</th>
                                                    <th class="product-subtotal">Cart value</th>
                                                   </a>
                                                </tr>
                                            </thead>
                                            <tbody>
                                             
                                             
                                              
                                                    <tr v-if="order" v-for="item in order" :key="item.id">
                                                        <router-link :to="'/myOrdersDetails/'+ item.id+''">
                                                   <td class="product-name">
                                                       <h4>{{ item.id }}</h4>
                                                   </td>
                                                   <td class="product-price">{{ item.address.address }}{{ item.address.city }}{{ item.address.pincode }}
                                                       {{ item.address.state }}
                                                   </td>
                                                   <td class="product-price">{{ item.payment_method }}
                                                   </td>
                                                   <td class="product-price">{{ item.total_value }}
                                                   </td>
                                                </router-link>
                                               </tr>
                                              
                                            
                                               

                                            </tbody>
                                        </table>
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
    name: 'Myorders',
    components: {
        Layout
    },
    data() {
        return {
            token: false,
            order:[],
            user_info: {
                'user_id': '',
                'auth': false
            },
        }
    },
    mounted() {
        this.getUser(),
        this.getMyOrders()
    },
    methods: {

        async getMyOrders() {
            try {
                let data = await axios.post(getUrlList().getMyOrders,
                    {
                        "token": this.user_info.user_id,
                        "auth": this.user_info.auth
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.user_info.user_id}`
                        }
                    }
                );
                console.log(data);
                if(data.status == 200 && data.data.data.data.length > 0){
                    this.order = data.data.data.data;
                }else{
                    console.log('No Data found');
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
