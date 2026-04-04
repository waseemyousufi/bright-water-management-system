<template>
  <div class="main-content">
    <breadcumb :page="$t('EditSale')" :folder="$t('ListSales')" />
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <validation-observer ref="edit_sale" v-if="!isLoading">
      <b-form @submit.prevent="Submit_Sale">
        <b-row>
          <b-col lg="12" md="12" sm="12">
            <b-card>
              <b-row>
                <!-- date  -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="date" :rules="{ required: true }" v-slot="validationContext">
                    <b-form-group :label="$t('date') + ' ' + '*'">
                      <b-form-input :state="getValidationState(validationContext)" aria-describedby="date-feedback"
                        type="date" v-model="sale.date"></b-form-input>
                      <b-form-invalid-feedback id="OrderTax-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>
                <!-- Customer -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="Customer" :rules="{ required: true }" v-slot="{ valid, errors }">
                    <b-form-group :label="$t('Customer') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="sale.client_id"
                        :reduce="label => label.value" :placeholder="$t('Choose_Customer')"
                        :options="clients.map(clients => ({ label: formatCustomerOptionLabel(clients), value: clients.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- warehouse -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="warehouse" :rules="{ required: true }" v-slot="{ valid, errors }">
                    <b-form-group :label="$t('warehouse') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" :disabled="details.length > 0"
                        @input="Selected_Warehouse" v-model="sale.warehouse_id" :reduce="label => label.value"
                        :placeholder="$t('Choose_Warehouse')"
                        :options="warehouses.map(warehouses => ({ label: warehouses.name, value: warehouses.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Product -->
                <b-col md="12" class="mb-5">
                  <h6>{{ $t('ProductName') }}</h6>

                  <div id="autocomplete" class="autocomplete">
                    <input :placeholder="$t('Scan_Search_Product_by_Code_Name')"
                      @input='e => search_input = e.target.value' @keyup="search(search_input)" @focus="handleFocus"
                      @blur="handleBlur" ref="product_autocomplete" class="autocomplete-input" />
                    <ul class="autocomplete-result-list" v-show="focused">
                      <li class="autocomplete-result" v-for="product_fil in product_filter"
                        @mousedown="SearchProduct(product_fil)">{{ getResultValue(product_fil) }}</li>
                    </ul>
                  </div>
                </b-col>

                <!-- Order products  -->
                <b-col md="12">
                  <h5>{{ $t('order_products') }} *</h5>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead class="bg-gray-300">
                        <tr>
                          <th scope="col">#</th>
                          <th scope="col">{{ $t('ProductName') }}</th>
                          <th scope="col">{{ $t('Net_Unit_Price') }}</th>
                          <th scope="col">{{ $t('CurrentStock') }}</th>
                          <th scope="col">{{ $t('Qty') }}</th>
                          <th scope="col">{{ $t('Discount') }}</th>
                          <!-- <th scope="col">{{$t('Tax')}}</th> -->
                          <th scope="col">{{ $t('SelectUnit') }}</th>
                          <th scope="col">{{ $t('SubTotal') }}</th>
                          <th scope="col" class="text-center">
                            <i class="fa fa-trash"></i>
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-if="details.length <= 0">
                          <td colspan="9">{{ $t('NodataAvailable') }}</td>
                        </tr>
                        <tr v-for="(detail,index) in details" :class="{ 'row_deleted': detail.del === 1 || detail.no_unit === 0 }"
                          :key="detail.detail_id">
                          <td>{{ detail.detail_id }}</td>
                          <td>
                            <span>{{ detail.code }}</span>
                            <br>
                            <span class="badge badge-success">{{ detail.name }}</span>

                          </td>
                          <td>

                            <fieldset class="form-group" id="__BVID__175">
                              <div tabindex="-1" role="group" class="bv-no-focus-ring">
                                <div role="group" class="input-group mb-1">
                                  <div class="input-group-prepend">
                                    <button type="button" class="input-group-text bv-no-focus-ring"
                                      style="cursor:pointer;background-color:#00ff80; color:#ffffff; font-weight: 500;"
                                      @click="swapCurrency(detail.currentIndex, index)">
                                      {{ currencies[detail.currentIndex].code }}
                                    </button>
                                  </div>
                                  <input class="form-control" v-model.number="detail.Net_price" @keyup="inputSale">

                                </div>
                              </div>
                            </fieldset>

                          </td>
                          <td>
                            <span class="badge badge-outline-warning">{{ detail.stock }} {{ detail.unitSale }}</span>
                          </td>
                          <td>
                            <div class="quantity">
                              <b-input-group>
                                <b-input-group-prepend>
                                  <span v-show="detail.no_unit !== 0" class="btn btn-primary btn-sm"
                                    @click="decrement(detail, detail.detail_id)">-</span>
                                </b-input-group-prepend>
                                <input class="form-control" @keyup="Verified_Qty(detail, detail.detail_id)" :min="0.00"
                                  :max="detail.stock" v-model.number="detail.quantity"
                                  :disabled="detail.del === 1 || detail.no_unit === 0">
                                <b-input-group-append>
                                  <span v-show="detail.no_unit !== 0" class="btn btn-primary btn-sm"
                                    @click="increment(detail, detail.detail_id)">+</span>
                                </b-input-group-append>
                              </b-input-group>
                            </div>
                          </td>
                          <td style="display:flex; align-items: center;">
                            
                            {{ currencies[detail.currentIndex].code }}

                            
                            <b-input-group style="width:80px;margin-left: 5px;">
                                                            <input type="text" class="form-control"
                                                                v-model.number="detail.DiscountNet" @keyup="inputDiscount">

                                                        </b-input-group>

                                                        </td>
                          <!-- <td>{{ currencies[detail.currentIndex].code }} {{formatNumber(detail.taxe * detail.quantity , 2)}}</td> -->

                          <td>
                            <!-- Unit Sale -->
                            <validation-provider name="Unit Sale" :rules="{ required: true }" v-slot="{ valid, errors }">
                              <b-form-group>
                                <v-select :class="{ 'is-invalid': !!errors.length }"
                                  :state="errors[0] ? false : (valid ? true : null)" v-model="detail.sale_unit_id"
                                  :placeholder="$t('Choose_Unit_Sale')" :reduce="label => label.value"
                                  :options="(detail.currentUnits).map(units => ({ label: units.unit_name, value: units.id }))"
                                  @input="$event && handleChange(detail.currentUnits, detail.detail_id, $event)"
                                  :clearable="false">

                                </v-select>
                                <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                              </b-form-group>
                            </validation-provider>
                            <!-- {{ $detail }} -->

                          </td>





                          <td>{{ currencies[detail.currentIndex].code }} {{ detail.subtotal.toFixed(2) }}</td>
                          <td v-show="detail.no_unit !== 0">
                            <!-- <i @click="Modal_Updat_Detail(detail)" class="i-Edit text-25 text-success"></i> -->
                            <i @click="delete_Product_Detail(detail.detail_id)"
                              class="i-Close-Window text-25 text-danger"></i>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </b-col>

                <div class="offset-md-9 col-md-3 mt-4">
                  <table class="table table-striped table-sm">
                    <tbody>
                      <tr>
                        <td class="bold">{{ $t('OrderTax') }}</td>
                        <td>
                          <span>{{ sale.currency }} {{ sale.TaxNet.toFixed(2) }} ({{ formatNumber(sale.tax_rate, 2) }}
                            %)</span>
                        </td>
                      </tr>
                      <tr>
                        <td class="bold">{{ $t('Discount') }}</td>
                        <td>{{ sale.currency }} {{ sale.discount.toFixed(2) }}</td>
                      </tr>
                      <tr>
                        <td class="bold">{{ $t('Shipping') }}</td>
                        <td>{{ sale.currency }} {{ sale.shipping.toFixed(2) }}</td>
                      </tr>
                      <tr>
                        <td>
                          <span class="font-weight-bold">{{ $t('Total') }}</span>
                        </td>
                        <td>
                          <span class="font-weight-bold" style="display:flex;align-items: center; gap: .5em;"> <button
                              type="button" class="input-group-text bv-no-focus-ring"
                              @click="changeTheGeneralCurrency(sale.totalCurrencyId)"
                              style="cursor:pointer;background-color:#00ff80; color:#ffffff; font-weight: 500;">
                              {{ currencies[sale.totalCurrencyId]?.code }}
                              <!-- @click="swapCurrency(detail.currentIndex, index)"> -->


                              <!-- {{ currencies[totalCurrencyId] }} -->
                            </button> {{ GrandTotal.toFixed(2) }}</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <!-- Order Tax  -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="Order Tax" :rules="{ regex: /^\d*\.?\d*$/ }" v-slot="validationContext">
                    <b-form-group :label="$t('OrderTax')">
                      <b-input-group append="%">
                        <b-form-input :state="getValidationState(validationContext)" aria-describedby="OrderTax-feedback"
                          label="Order Tax" v-model.number="sale.tax_rate" @keyup="keyup_OrderTax()"></b-form-input>
                      </b-input-group>
                      <b-form-invalid-feedback id="OrderTax-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Discount -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="Discount" :rules="{ regex: /^\d*\.?\d*$/ }" v-slot="validationContext">
                    <b-form-group :label="$t('Discount')">
                      <b-input-group :append="currencies[sale.totalCurrencyId]?.code">
                        <b-form-input :state="getValidationState(validationContext)" aria-describedby="Discount-feedback"
                          label="Discount" v-model.number="sale.discount" @keyup="keyup_Discount()"></b-form-input>
                      </b-input-group>
                      <b-form-invalid-feedback id="Discount-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Shipping  -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="Shipping" :rules="{ regex: /^\d*\.?\d*$/ }" v-slot="validationContext">
                    <b-form-group :label="$t('Shipping')">
                      <b-input-group :append="currencies[sale.totalCurrencyId]?.code">
                        <b-form-input :state="getValidationState(validationContext)" aria-describedby="Shipping-feedback"
                          label="Shipping" v-model.number="sale.shipping" @keyup="keyup_Shipping()"></b-form-input>
                      </b-input-group>
                      <b-form-invalid-feedback id="Shipping-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Status  -->
                <b-col lg="4" md="4" sm="12" class="mb-3">
                  <validation-provider name="Status" :rules="{ required: true }" v-slot="{ valid, errors }">
                    <b-form-group :label="$t('Status') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="sale.statut"
                        :reduce="label => label.value" :placeholder="$t('Choose_Status')" :options="[
                          { label: 'completed', value: 'completed' },
                          { label: 'Pending', value: 'pending' },
                          { label: 'ordered', value: 'ordered' }
                        ]"></v-select>
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <b-col md="12">
                  <b-form-group :label="$t('Note')">
                    <textarea v-model="sale.notes" rows="4" class="form-control"
                      :placeholder="$t('Afewwords')"></textarea>
                  </b-form-group>
                </b-col>
                <b-col md="12">
                  <b-form-group>
                    <b-button variant="primary" @click="Submit_Sale" :disabled="SubmitProcessing">{{ $t('submit')
                    }}</b-button>
                    <div v-once class="typo__p" v-if="SubmitProcessing">
                      <div class="spinner sm spinner-primary mt-3"></div>
                    </div>
                  </b-form-group>
                </b-col>
              </b-row>
            </b-card>
          </b-col>
        </b-row>
      </b-form>
    </validation-observer>

    <!-- Modal Update Detail Product -->
    <validation-observer ref="Update_Detail">
      <b-modal hide-footer size="lg" id="form_Update_Detail" :title="detail.name">
        <b-form @submit.prevent="submit_Update_Detail">
          <b-row>
            <!-- Unit Price -->
            <b-col lg="6" md="6" sm="12">
              <validation-provider name="Product Price" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                v-slot="validationContext">
                <b-form-group :label="$t('ProductPrice') + ' ' + '*'" id="Price-input">
                  <b-form-input label="Product Price" v-model.number="detail.Unit_price"
                    :state="getValidationState(validationContext)" aria-describedby="Price-feedback"></b-form-input>
                  <b-form-invalid-feedback id="Price-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                </b-form-group>
              </validation-provider>
            </b-col>

            <!-- Tax Method -->
            <b-col lg="6" md="6" sm="12">
              <validation-provider name="Tax Method" :rules="{ required: true }" v-slot="{ valid, errors }">
                <b-form-group :label="$t('TaxMethod') + ' ' + '*'">
                  <v-select :class="{ 'is-invalid': !!errors.length }" :state="errors[0] ? false : (valid ? true : null)"
                    v-model="detail.tax_method" :reduce="label => label.value" :placeholder="$t('Choose_Method')"
                    :options="[
                      { label: 'Exclusive', value: '1' },
                      { label: 'Inclusive', value: '2' }
                    ]"></v-select>
                  <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                </b-form-group>
              </validation-provider>
            </b-col>

            <!-- Tax Rate -->
            <b-col lg="6" md="6" sm="12">
              <validation-provider name="Order Tax" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                v-slot="validationContext">
                <b-form-group :label="$t('OrderTax') + ' ' + '*'">
                  <b-input-group append="%">
                    <b-form-input label="Order Tax" v-model.number="detail.tax_percent"
                      :state="getValidationState(validationContext)" aria-describedby="OrderTax-feedback"></b-form-input>
                  </b-input-group>
                  <b-form-invalid-feedback id="OrderTax-feedback">{{ validationContext.errors[0]
                  }}</b-form-invalid-feedback>
                </b-form-group>
              </validation-provider>
            </b-col>

            <!-- Discount Method -->
            <b-col lg="6" md="6" sm="12">
              <validation-provider name="Discount Method" :rules="{ required: true }" v-slot="{ valid, errors }">
                <b-form-group :label="$t('Discount_Method') + ' ' + '*'">
                  <v-select v-model="detail.discount_Method" :reduce="label => label.value"
                    :placeholder="$t('Choose_Method')" :class="{ 'is-invalid': !!errors.length }"
                    :state="errors[0] ? false : (valid ? true : null)" :options="[
                      { label: 'Percent %', value: '1' },
                      { label: 'Fixed', value: '2' }
                    ]"></v-select>
                  <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                </b-form-group>
              </validation-provider>
            </b-col>

            <!-- Discount Rate -->
            <b-col lg="6" md="6" sm="12">
              <validation-provider name="Discount Rate" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                v-slot="validationContext">
                <b-form-group :label="$t('Discount') + ' ' + '*'">
                  <b-form-input label="Discount" v-model.number="detail.discount"
                    :state="getValidationState(validationContext)" aria-describedby="Discount-feedback"></b-form-input>
                  <b-form-invalid-feedback id="Discount-feedback">{{ validationContext.errors[0]
                  }}</b-form-invalid-feedback>
                </b-form-group>
              </validation-provider>
            </b-col>

            <!-- Imei or serial numbers -->
            <b-col lg="12" md="12" sm="12" v-show="detail.is_imei">
              <b-form-group :label="$t('Add_product_IMEI_Serial_number')">
                <b-form-input label="Add_product_IMEI_Serial_number" v-model="detail.imei_number"
                  :placeholder="$t('Add_product_IMEI_Serial_number')"></b-form-input>
              </b-form-group>
            </b-col>

            <b-col md="12">
              <b-form-group>
                <b-button variant="primary" type="submit" :disabled="Submit_Processing_detail">{{ $t('submit')
                }}</b-button>
                <div v-once class="typo__p" v-if="Submit_Processing_detail">
                  <div class="spinner sm spinner-primary mt-3"></div>
                </div>
              </b-form-group>
            </b-col>
          </b-row>
        </b-form>
      </b-modal>
    </validation-observer>
  </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";
import NProgress from "nprogress";

export default {
  metaInfo: {
    title: "Edit Sale"
  },
  data() {
    return {
      focused: false,
      timer: null,
      search_input: '',
      product_filter: [],
      isLoading: true,
      SubmitProcessing: false,
      Submit_Processing_detail: false,
      warehouses: [],
      currencies: [],
      clients: [],
      products: [],
      details: [],
      detail: {},
      sales: [],
      sale: {
        id: "",
        date: "",
        statut: "",
        notes: "",
        client_id: "",
        warehouse_id: "",
        tax_rate: 0,
        TaxNet: 0,
        shipping: 0,
        generalCurrencyId: '',
        discount: 0
      },
      total: 0,
      GrandTotal: 0,
      product: {
        id: "",
        code: "",
        stock: "",
        quantity: 1,
        discount: "",
        DiscountNet: "",
        discount_Method: "",
        sale_unit_id: "",
        no_unit: "",
        name: "",
        unitSale: "",
        Net_price: "",
        Total_price: "",
        Unit_price: "",
        subtotal: "",
        product_id: "",
        detail_id: "",
        taxe: "",
        tax_percent: "",
        tax_method: "",
        product_variant_id: "",
        del: "",
        etat: "",
        is_imei: "",
        imei_number: "",
      }
    };
  },

  computed: {
    ...mapGetters(["currentUser"])
  },

  methods: {
    formatCustomerOptionLabel(client) {
      if (!client) {
        return "";
      }

      return client.phone
        ? `${client.name} (${client.phone})`
        : client.name;
    },

    inputDiscount(){
            
            // console.log(this.details[index].subtotal, this.details[index].discount,this.details[index].quantity)
            // this.details[index].subtotal = this.details[index].subtotal - (this.details[index].DiscountNet * this.details[index].quantity);
            this.Calcul_Total();
        },

    changeTheGeneralCurrency(previousCurrencyId) {

      this.sale.totalCurrencyId = (this.sale.totalCurrencyId + 1) % this.currencies.length;
      this.sale.discount = this.sale.discount / ((this.currencies[previousCurrencyId]).rate) * ((this.currencies[this.sale.totalCurrencyId]).rate)
      this.sale.TaxNet = this.sale.TaxNet / ((this.currencies[previousCurrencyId]).rate) * ((this.currencies[this.sale.totalCurrencyId]).rate)
      this.sale.shipping = this.sale.shipping / ((this.currencies[previousCurrencyId]).rate) * ((this.currencies[this.sale.totalCurrencyId]).rate)

      this.generalCurrencyId = this.currencies[this.sale.totalCurrencyId].id;
      this.Calcul_Total()

    },

    swapCurrency(previousCurrencyId, i) {
            this.details[i].currentIndex = (this.details[i].currentIndex + 1) % this.currencies.length;
            // console.log(this.currencies[this.details[i].currentIndex]);

            this.details[i].currency_id = this.currencies[this.details[i].currentIndex].id;


            this.details[i].Net_price = (this.details[i].Net_price / (this.currencies[previousCurrencyId]).rate) * (this.currencies[this.details[i].currentIndex]).rate;

            this.Update_Detail()
        },

    inputSale() {
      this.Update_Detail()

    },

    handleChange(units, detailId, selectedUnitId) {

      // console.log(units,detailId,selectedUnitId)

      if (selectedUnitId == null) {
        return;
      }
      let selectedUnit = units.find(unit => unit.id == selectedUnitId)

      this.decheckingData = (this.details).map((singleDetail) => {
        if (singleDetail.detail_id == detailId) {
          // console.log(units);
          // console.log(singleDetail);
          // console.log(singleDetail.Net_price);

          for (let i = 0; i < this.details.length; i++) {

            if (this.details[i].detail_id == detailId) {


              // console.log(this.details[i].Net_price, this.details[i].fix_price / parseInt(selectedUnit.operator_value), this.details[i].fix_price)

              this.details[i].Net_price = this.details[i].fix_price / parseInt(selectedUnit.operator_value)

              this.Update_Detail()


            }
          }
        }




      })

      // Do something with selectedUnit
      // console.log(units,productId,selectedUnitId);
    },


    handleFocus() {
      this.focused = true
    },

    handleBlur() {
      this.focused = false
    },


    normalizeSelectValue(value) {
      if (value && typeof value === "object") {
        if (Object.prototype.hasOwnProperty.call(value, "value")) {
          return value.value;
        }
        if (Object.prototype.hasOwnProperty.call(value, "id")) {
          return value.id;
        }
      }
      return value;
    },

    //--- Submit Validate Update Sale
    Submit_Sale() {
      this.sale.client_id = this.normalizeSelectValue(this.sale.client_id);
      this.sale.warehouse_id = this.normalizeSelectValue(this.sale.warehouse_id);
      this.sale.statut = this.normalizeSelectValue(this.sale.statut);

      if (!this.sale.date || !this.sale.client_id || !this.sale.warehouse_id || !this.sale.statut) {
        this.makeToast(
          "danger",
          this.$t("Please_fill_the_form_correctly"),
          this.$t("Failed")
        );
        return;
      }

      if (this.$refs.edit_sale && typeof this.$refs.edit_sale.reset === "function") {
        this.$refs.edit_sale.reset();
      }
      this.Update_Sale();
    },
    //---Submit Validation Update Detail
    submit_Update_Detail() {
      this.$refs.Update_Detail.validate().then(success => {
        if (!success) {
          return;
        } else {
          this.Update_Detail();
        }
      });
    },
    //---Validate State Fields
    getValidationState({ dirty, validated, valid = null }) {
      return dirty || validated ? valid : null;
    },

    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },

    //---------------------------- Show Modal Update Detail Product
    Modal_Updat_Detail(detail) {
      NProgress.start();
      NProgress.set(0.1);
      this.detail = {};
      this.detail.name = detail.name;
      this.detail.detail_id = detail.detail_id;
      this.detail.Unit_price = detail.Unit_price;
      this.detail.tax_method = detail.tax_method;
      this.detail.discount_Method = detail.discount_Method;
      this.detail.discount = detail.discount;
      this.detail.quantity = detail.quantity;
      this.detail.tax_percent = detail.tax_percent;
      this.detail.is_imei = detail.is_imei;
      this.detail.imei_number = detail.imei_number;

      setTimeout(() => {
        NProgress.done();
        this.$bvModal.show("form_Update_Detail");
      }, 1000);

    },

    //---------------------------- Submit Update Detail Product

    Update_Detail() {
      NProgress.start();
      NProgress.set(0.1);
      this.Submit_Processing_detail = true;
      for (var i = 0; i < this.details.length; i++) {
        if (this.details[i].detail_id === this.detail.detail_id) {
          this.details[i].tax_percent = this.detail.tax_percent;
          this.details[i].Unit_price = this.detail.Unit_price;
          this.details[i].quantity = this.detail.quantity;
          this.details[i].tax_method = this.detail.tax_method;
          this.details[i].discount_Method = this.detail.discount_Method;
          this.details[i].discount = this.detail.discount;
          this.details[i].imei_number = this.detail.imei_number;

          if (this.details[i].discount_Method == "2") {
            //Fixed
            this.details[i].DiscountNet = this.detail.discount;
          } else {
            //Percentage %
            this.details[i].DiscountNet = parseFloat(
              (this.detail.Unit_price * this.details[i].discount) / 100
            );
          }

          if (this.details[i].tax_method == "1") {
            //Exclusive
            this.details[i].Net_price = parseFloat(
              this.detail.Unit_price - this.details[i].DiscountNet
            );

            this.details[i].taxe = parseFloat(
              (this.detail.tax_percent *
                (this.detail.Unit_price - this.details[i].DiscountNet)) /
              100
            );
          } else {
            //Inclusive
            this.details[i].Net_price = parseFloat(
              (this.detail.Unit_price - this.details[i].DiscountNet) /
              (this.detail.tax_percent / 100 + 1)
            );

            this.details[i].taxe = parseFloat(
              this.detail.Unit_price -
              this.details[i].Net_price -
              this.details[i].DiscountNet
            );
          }

          this.$forceUpdate();
        }
      }
      this.Calcul_Total();

      setTimeout(() => {
        NProgress.done();
        this.Submit_Processing_detail = false;
        this.$bvModal.hide("form_Update_Detail");
      }, 1000);

    },

    // Search Products
    search() {

      if (this.timer) {
        clearTimeout(this.timer);
        this.timer = null;
      }

      if (this.search_input.length < 1) {

        return this.product_filter = [];
      }
      if (this.sale.warehouse_id != "" && this.sale.warehouse_id != null) {
        this.timer = setTimeout(() => {
          const product_filter = this.products.filter(product => product.code === this.search_input || product.barcode.includes(this.search_input));
          if (product_filter.length === 1) {
            this.SearchProduct(product_filter[0])
          } else {
            this.product_filter = this.products.filter(product => {
              return (
                product.name.toLowerCase().includes(this.search_input.toLowerCase()) ||
                product.code.toLowerCase().includes(this.search_input.toLowerCase()) ||
                product.barcode.toLowerCase().includes(this.search_input.toLowerCase())
              );
            });
          }
        }, 800);
      } else {
        this.makeToast(
          "warning",
          this.$t("SelectWarehouse"),
          this.$t("Warning")
        );
      }

    },


    //-------------- get Result Value Search Product

    getResultValue(result) {
      return result.code + " " + "(" + result.name + ")";
    },

    //-------------- Submit Search Product

    SearchProduct(result) {
      this.product = {};
      if (
        this.details.length > 0 &&
        this.details.some(detail => detail.code === result.code)
      ) {
        this.makeToast("warning", this.$t("AlreadyAdd"), this.$t("Warning"));
      } else {
        this.product.code = result.code;
        this.product.no_unit = 1;
        this.product.stock = result.qte_sale;
        if (result.qte_sale < 1) {
          this.product.quantity = result.qte_sale;
        } else {
          this.product.quantity = 1;
        }
        this.product.product_variant_id = result.product_variant_id;
        this.Get_Product_Details(result.id);
      }

      this.search_input = '';
      this.$refs.product_autocomplete.value = "";
      this.product_filter = [];
    },

    //---------------------- Event Select Warehouse ------------------------------\\
    Selected_Warehouse(value) {
      this.search_input = '';
      this.product_filter = [];
      this.Get_Products_By_Warehouse(value);
    },

    //------------------------------------ Get Products By Warehouse -------------------------\\

    Get_Products_By_Warehouse(id) {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get("get_Products_by_warehouse/" + id + "?stock=" + 1 + "&is_sale=" + 1)
        .then(response => {
          this.products = response.data;
          NProgress.done();

        })
        .catch(error => {
        });
    },

    //----------------------------------------- Add Product to order list -------------------------\\
    add_product() {
      if (this.details.length > 0) {
        this.Last_Detail_id();
      } else if (this.details.length === 0) {
        this.product.detail_id = 1;
      }

      this.details.push(this.product);

      if (this.product.is_imei) {
        this.Modal_Updat_Detail(this.product);
      }
    },

    //-----------------------------------Verified QTY ------------------------------\\
    Verified_Qty(detail, id) {
      for (var i = 0; i < this.details.length; i++) {
        if (this.details[i].detail_id === id) {
          if (isNaN(detail.quantity)) {
            this.details[i].quantity = detail.qte_copy;
          }

          if (detail.etat == "new" && detail.quantity > detail.stock) {
            this.makeToast("warning", this.$t("LowStock"), this.$t("Warning"));
            this.details[i].quantity = detail.stock;
          } else if (
            detail.etat == "current" &&
            detail.quantity > detail.stock + detail.qte_copy
          ) {
            this.makeToast("warning", this.$t("LowStock"), this.$t("Warning"));
            this.details[i].quantity = detail.qte_copy;
          } else {
            this.details[i].quantity = detail.quantity;
          }
        }
      }

      this.$forceUpdate();
      this.Calcul_Total();
    },

    //-----------------------------------increment QTY ------------------------------\\

    increment(detail, id) {
      for (var i = 0; i < this.details.length; i++) {
        if (this.details[i].detail_id == id) {
          if (detail.etat == "new" && detail.quantity + 1 > detail.stock) {
            this.makeToast("warning", this.$t("LowStock"), this.$t("Warning"));
          } else if (
            detail.etat == "current" &&
            detail.quantity + 1 > detail.stock + detail.qte_copy
          ) {
            this.makeToast("warning", this.$t("LowStock"), this.$t("Warning"));
          } else {
            this.formatNumber(this.details[i].quantity++, 2);
          }
        }
      }
      this.$forceUpdate();
      this.Calcul_Total();
    },

    //-----------------------------------decrement QTY ------------------------------\\

    decrement(detail, id) {
      for (var i = 0; i < this.details.length; i++) {
        if (this.details[i].detail_id == id) {
          if (detail.quantity - 1 > 0) {
            if (detail.etat == "new" && detail.quantity - 1 > detail.stock) {
              this.makeToast(
                "warning",
                this.$t("LowStock"),
                this.$t("Warning")
              );
            } else if (
              detail.etat == "current" &&
              detail.quantity - 1 > detail.stock + detail.qte_copy
            ) {
              this.makeToast(
                "warning",
                this.$t("LowStock"),
                this.$t("Warning")
              );
            } else {
              this.formatNumber(this.details[i].quantity--, 2);
            }
          }
        }
      }
      this.$forceUpdate();
      this.Calcul_Total();
    },

    //---------- keyup OrderTax
    keyup_OrderTax() {
      if (isNaN(this.sale.tax_rate)) {
        this.sale.tax_rate = 0;
      } else if (this.sale.tax_rate == '') {
        this.sale.tax_rate = 0;
        this.Calcul_Total();
      } else {
        this.Calcul_Total();
      }
    },

    //---------- keyup Discount

    keyup_Discount() {
      if (isNaN(this.sale.discount)) {
        this.sale.discount = 0;
      } else if (this.sale.discount == '') {
        this.sale.discount = 0;
        this.Calcul_Total();
      } else {
        this.Calcul_Total();
      }
    },

    //---------- keyup Shipping

    keyup_Shipping() {
      if (isNaN(this.sale.shipping)) {
        this.sale.shipping = 0;
      } else if (this.sale.shipping == '') {
        this.sale.shipping = 0;
        this.Calcul_Total();
      } else {
        this.Calcul_Total();
      }
    },

    //------------------------------Formetted Numbers -------------------------\\
    formatNumber(number, dec) {
      const value = (typeof number === "string"
        ? number
        : number.toString()
      ).split(".");
      if (dec <= 0) return value[0];
      let formated = value[1] || "";
      if (formated.length > dec)
        return `${value[0]}.${formated.substr(0, dec)}`;
      while (formated.length < dec) formated += "0";
      return `${value[0]}.${formated}`;
    },

    //-----------------------------------------Calcul Total ------------------------------\\
    Calcul_Total() {
      this.total = 0;
      for (var i = 0; i < this.details.length; i++) {
        var tax = this.details[i].taxe * this.details[i].quantity;
        this.details[i].subtotal = parseFloat(
          this.details[i].quantity * this.details[i].Net_price + tax
        );
        this.details[i].subtotal = parseFloat(this.details[i].subtotal - (this.details[i].DiscountNet * this.details[i].quantity))
        this.total = parseFloat(this.total + this.details[i].subtotal / ((this.currencies[this.details[i].currentIndex]).rate ) * ((this.currencies[this.sale.totalCurrencyId]).rate));
      }

      const total_without_discount = parseFloat(
        this.total - this.sale.discount
      );
      this.sale.TaxNet = parseFloat(
        (total_without_discount * this.sale.tax_rate) / 100
      );
      this.GrandTotal = parseFloat(
        total_without_discount + this.sale.TaxNet + this.sale.shipping
      );

      var grand_total = this.GrandTotal.toFixed(2);
      this.GrandTotal = parseFloat(grand_total);
    },

    //-----------------------------------Delete Detail Product ------------------------------\\
    delete_Product_Detail(id) {
      for (var i = 0; i < this.details.length; i++) {
        if (id === this.details[i].detail_id) {
          this.details.splice(i, 1);
          this.Calcul_Total();
        }
      }
    },

    //-----------------------------------verified Order List ------------------------------\\

    verifiedForm() {
      if (this.details.length <= 0) {
        this.makeToast(
          "warning",
          this.$t("AddProductToList"),
          this.$t("Warning")
        );
        return false;
      } else {
        var count = 0;
        for (var i = 0; i < this.details.length; i++) {
          if (
            this.details[i].quantity == "" ||
            this.details[i].quantity === 0
          ) {
            count += 1;
          }
        }

        if (count > 0) {
          this.makeToast("warning", this.$t("AddQuantity"), this.$t("Warning"));
          return false;
        } else {
          return true;
        }
      }
    },

    //--------------------------------- Update Sale -------------------------\\
    Update_Sale() {
      if (this.verifiedForm()) {
        this.SubmitProcessing = true;
        // Start the progress bar.
        NProgress.start();
        NProgress.set(0.1);
        let id = this.$route.params.id;
        axios
          .put(`sales/${id}`, {
            date: this.sale.date,
            client_id: this.sale.client_id,
            GrandTotal: this.GrandTotal,
            warehouse_id: this.sale.warehouse_id,
            statut: this.sale.statut,
            notes: this.sale.notes,
            tax_rate: this.sale.tax_rate ? this.sale.tax_rate : 0,
            TaxNet: this.sale.TaxNet ? this.sale.TaxNet : 0,
            discount: this.sale.discount ? this.sale.discount : 0,
            shipping: this.sale.shipping ? this.sale.shipping : 0,
            generalCurrencyId: this.currencies[this.sale.totalCurrencyId].id,
            details: this.details
          })
          .then(response => {
            this.makeToast(
              "success",
              this.$t("Update.TitleSale"),
              this.$t("Success")
            );
            NProgress.done();
            this.SubmitProcessing = false;

            this.$router.push({ name: "index_sales" });
          })
          .catch(error => {
            NProgress.done();
            this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
            this.SubmitProcessing = false;
          });
      }
    },

    //-------------------------------- Get Last Detail Id -------------------------\\
    Last_Detail_id() {
      this.product.detail_id = 0;
      var len = this.details.length;
      this.product.detail_id = this.details[len - 1].detail_id + 1;
    },

    //---------------------------------Get Product Details ------------------------\\

    Get_Product_Details(product_id) {
      axios.get("products/" + product_id).then(response => {
        this.product.del = 0;
        this.product.id = 0;
        this.product.etat = "new";
        this.product.discount = 0;
        this.product.DiscountNet = 0;
        this.product.discount_Method = "2";
        this.product.product_id = response.data.id;
        this.product.name = response.data.name;
        this.product.Net_price = response.data.Net_price;
        this.product.Unit_price = response.data.Unit_price;
        this.product.taxe = response.data.tax_price;
        this.product.tax_method = response.data.tax_method;
        this.product.tax_percent = response.data.tax_percent;
        this.product.unitSale = response.data.unitSale;
        this.product.sale_unit_id = response.data.sale_unit_id;
        this.product.is_imei = response.data.is_imei;
        this.product.currency_id = response.data.currency_id;
        this.product.currentIndex = response.data.currentIndex;
        this.product.currentUnits = response.data.units;
        this.product.imei_number = '';
        this.add_product();
        this.Calcul_Total();
      });
    },

    //--------------------------------------- Get Elements ------------------------------\\
    GetElements() {
      let id = this.$route.params.id;
      axios
        .get(`sales/${id}/edit`)
        .then(response => {
          console.log(response.data)
          this.sale = response.data.sale;
          this.details = response.data.details;
          this.clients = response.data.clients;
          this.currencies = response.data.currencies;
          this.warehouses = response.data.warehouses;
          this.Get_Products_By_Warehouse(this.sale.warehouse_id);
          this.Calcul_Total();
          this.isLoading = false;
        })
        .catch(response => {
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
    }
  },

  //----------------------------- Created function-------------------
  created() {
    this.GetElements();
  }
};
</script>

<style scoped>
.quantity .btn.btn-primary.btn-sm {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 0.35rem;
  font-size: 0.9rem;
  line-height: 1;
  height: auto;
  min-width: 1.4rem;
  text-align: center;
}
</style>


