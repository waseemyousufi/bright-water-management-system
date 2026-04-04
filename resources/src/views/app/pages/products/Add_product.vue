<template>
  <div class="main-content">
    <breadcumb :page="$t('AddProduct')" :folder="$t('Products')" />
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <validation-observer ref="Create_Product" v-if="!isLoading">
      <b-form @submit.prevent="Submit_Product" enctype="multipart/form-data">
        <b-row>
          <b-col md="8" class="mb-2">
            <b-card>
              <b-row>
                <!-- Name -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Name" :rules="{ required: true, min: 3, max: 55 }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('Name_product') + ' ' + '*'">
                      <b-form-input :state="getValidationState(validationContext)" aria-describedby="Name-feedback"
                        label="Name" :placeholder="$t('Enter_Name_Product')" :value="product.name"
                        @input="value => { product.name = value; validationContext.validate(value); }"></b-form-input>
                      <b-form-invalid-feedback id="Name-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Code Product"-->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="createProductCodeProvider" name="Code Product" :rules="{ required: true }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('CodeProduct') + ' ' + '*'">
                      <div class="input-group">
                        <b-form-input :class="{ 'is-invalid': !!validationContext.errors.length }"
                          :state="getValidationState(validationContext)" aria-describedby="CodeProduct-feedback"
                          type="text" v-model="product.code"
                          @input="validationContext.validate($event)"></b-form-input>
                        <b-form-invalid-feedback id="CodeProduct-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                      </div>
                      <span>{{ $t('Scan_your_barcode_and_select_the_correct_symbology_below') }}</span>
                      <b-alert show variant="danger" class="error mt-1" v-if="code_exist != ''">{{ code_exist }}</b-alert>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Category -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="createProductCategoryProvider" name="category" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('Categorie') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" :reduce="label => label.value"
                        :placeholder="$t('Choose_Category')" v-model="product.category_id" @input="validate"
                        :options="categories.map(categories => ({ label: categories.name, value: categories.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>


                <!-- Brand  -->
                <b-col md="6" class="mb-2">
                  <b-form-group :label="$t('Brand')">
                    <v-select :placeholder="$t('Choose_Brand')" :reduce="label => label.value" v-model="product.brand_id"
                      :options="brands.map(brands => ({ label: brands.name, value: brands.id }))" />
                  </b-form-group>
                </b-col>

                <!-- Barcode Symbology  -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="createProductBarcodeProvider" name="Barcode Symbology" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('BarcodeSymbology') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="product.Type_barcode"
                        @input="validate"
                        :reduce="label => label.value" :placeholder="$t('Choose_Symbology')" :options="[
                          { label: 'Code 128', value: 'CODE128' },
                          { label: 'Code 39', value: 'CODE39' },
                          { label: 'EAN8', value: 'EAN8' },
                          { label: 'EAN13', value: 'EAN13' },
                          { label: 'UPC', value: 'UPC' },
                        ]"></v-select>
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>

                    </b-form-group>
                  </validation-provider>
                </b-col>


                <!-- Product Cost -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Product Cost" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('ProductCost') + ' ' + '*'">
                      <b-form-input :state="getValidationState(validationContext)" aria-describedby="ProductCost-feedback"
                        label="Cost" :placeholder="$t('Enter_Product_Cost')" :value="product.cost"
                        @input="value => { product.cost = value; validationContext.validate(value); }">



                      </b-form-input>
                      <b-input-group-append style="position: absolute; inset-inline-end: 0; top: 50%; transform: translateY(-50%);"
>
                        <b-button variant="primary">
                          <span>
                            {{ getCurrencyCode(currentIndex) }}
                            <!-- <i class="i-Add-User"></i> -->
                          </span>
                        </b-button>
                      </b-input-group-append>

                      <b-form-invalid-feedback id="ProductCost-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Product Price -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Product Price" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('ProductPrice') + ' ' + '*'">
                      <b-form-input :state="getValidationState(validationContext)"
                        aria-describedby="ProductPrice-feedback" label="Price" :placeholder="$t('Enter_Product_Price')"
                        :value="product.price"
                        @input="value => { product.price = value; validationContext.validate(value); }"></b-form-input>
                      <b-input-group-append style="position: absolute; inset-inline-end: 0; top: 50%; transform: translateY(-50%);" @click="swapCurrency">
                        <b-button variant="primary">
                          <span>
                            {{ getCurrencyCode(currentIndex) }}
                          </span>
                        </b-button>
                      </b-input-group-append>

                      <b-form-invalid-feedback id="ProductPrice-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>



                </b-col>


                <!-- Unit Product -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Unit Product" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('UnitProduct') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_id" class="required"
                        required @input="value => { Selected_Unit(value); validate(value); }"
                        :placeholder="$t('Choose_Unit_Product')" :reduce="label => label.value"
                        :options="units.map(units => ({ label: units.name, value: units.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Unit Sale -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Unit Sale" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('UnitSale') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_sale_id"
                        :placeholder="$t('Choose_Unit_Sale')" :reduce="label => label.value" @input="validate"
                        :options="saleUnit.map(units_sub => ({ label: units_sub.name, value: units_sub.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Unit Purchase -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Unit Purchase" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('UnitPurchase') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_purchase_id"
                        :placeholder="$t('Choose_Unit_Purchase')" :reduce="label => label.value" @input="validate"
                        :options="units_sub.map(units_sub => ({ label: units_sub.name, value: units_sub.id }))" />
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Stock Alert -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Stock Alert" :rules="{ regex: /^\d*\.?\d*$/ }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('StockAlert')">
                      <b-form-input :state="getValidationState(validationContext)" aria-describedby="StockAlert-feedback"
                        label="Stock alert" :placeholder="$t('Enter_Stock_alert')"
                        v-model="product.stock_alert" @input="validationContext.validate"></b-form-input>
                      <b-form-invalid-feedback id="StockAlert-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>



                <!-- Order Tax -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Order Tax" :rules="{ regex: /^\d*\.?\d*$/ }"
                    v-slot="validationContext" :detect-input="false">
                    <b-form-group :label="$t('OrderTax')">
                      <div class="input-group">
                        <input :state="getValidationState(validationContext)" aria-describedby="OrderTax-feedback"
                          v-model.number="product.TaxNet" type="text" class="form-control"
                          @input="validationContext.validate($event.target.value)">
                        <div class="input-group-append">
                          <span class="input-group-text">%</span>
                        </div>
                      </div>
                      <b-form-invalid-feedback id="OrderTax-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <!-- Tax Method -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider ref="createProductTaxMethodProvider" name="Tax Method" :rules="{ required: true }"
                    v-slot="{ valid, errors = [], validate }" :detect-input="false">
                    <b-form-group :label="$t('TaxMethod') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" v-model="product.tax_method"
                        @input="validate"
                        :reduce="label => label.value" :placeholder="$t('Choose_Method')" :options="[
                          { label: 'Exclusive', value: '1' },
                          { label: 'Inclusive', value: '2' }
                        ]"></v-select>
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                <b-col md="12" class="mb-2">
                  <b-form-group :label="$t('Description')">
                    <textarea rows="4" class="form-control" :placeholder="$t('Afewwords')"
                      v-model="product.note"></textarea>
                  </b-form-group>
                </b-col>  


                <!-- Expiry Date  start here -->
                <b-col md="12 mb-2" v-if="is_expiryDate">
                  <ValidationProvider rules vid="expiryDate" v-slot="x">
                    <div class="form-check">
                      <label class="checkbox checkbox-outline-primary">
                        <input type="checkbox" v-model="product.is_expiryDate">
                        <h5>{{ $t('Product_Has_Expiry_date') }}</h5>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </ValidationProvider>
                  <!-- <b-col md="6 mb-2" v-show="product.is_expiryDate">

                      <div style="display: flex;align-items: center; justify-content: center; width:100%;">




                        <date-picker v-model="dateModel" ref="datePickerCheck" :locale="product.currentLocale"
                        style="width:100%"   @change="handleDateChange"></date-picker>


                        <select v-model="product.currentLocale" @change="changeLocale" style="padding:.4em">

                          <option value="en"> Milade </option>

                          <option value="fa"> Hijre </option>

                        </select>

                      </div>

                  </b-col> -->
                </b-col>
                <!-- v-show="product.is_expiryDate" -->

                <!-- Expiry Date end here -->

                <!-- Multiple Variants -->
                <b-col md="12 mb-2">
                  <ValidationProvider rules vid="product" v-slot="x">
                    <div class="form-check">
                      <label class="checkbox checkbox-outline-primary">
                        <input type="checkbox" v-model="product.is_variant">
                        <h5>{{ $t('ProductHasMultiVariants') }}</h5>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </ValidationProvider>
                </b-col>
                <b-col md="12 mb-5" v-if="product.is_variant">
                  <vue-tags-input placeholder="+ add" v-model="tag" :tags="variants" class="tag-custom text-15"
                    @adding-duplicate="showNotifDuplicate()" @tags-changed="newTags => variants = newTags" />
                </b-col>

                <!-- Product_Has_Imei_Serial_number -->
                <b-col md="12 mb-2">
                  <ValidationProvider rules vid="product" v-slot="x">
                    <div class="form-check">
                      <label class="checkbox checkbox-outline-primary">
                        <input type="checkbox" v-model="product.is_imei">
                        <h5>{{ $t('Product_Has_Imei_Serial_number') }}</h5>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </ValidationProvider>
                </b-col>

                <!-- This_Product_Not_For_Selling -->
                <b-col md="12 mb-2">
                  <ValidationProvider rules vid="product" v-slot="x">
                    <div class="form-check">
                      <label class="checkbox checkbox-outline-primary">
                        <input type="checkbox" v-model="product.not_selling">
                        <h5>{{ $t('This_Product_Not_For_Selling') }}</h5>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </ValidationProvider>
                </b-col>

              </b-row>
            </b-card>
          </b-col>


          <b-col md="4">
            <!-- upload-multiple-image -->

            <b-card>

              <div class="card-header">

                <h5>{{ $t('MultipleImage') }}</h5>

              </div>

              <div class="card-body">

                <b-row class="form-group">

                  <b-col md="12 mb-5">

                    <div id="my-strictly-unique-vue-upload-multiple-image" class="d-flex justify-content-center">
                      <vue-upload-multiple-image @upload-success="uploadImageSuccess" @before-remove="beforeRemove"
                        dragText="Drag & Drop Multiple images For product" dropText="Drag & Drop image"
                        browseText="(or) Select" accept=image/gif,image/jpeg,image/png,image/bmp,image/jpg
                        primaryText='success' markIsPrimaryText='success' popupText='have been successfully uploaded'
                        :data-images="images" idUpload="myIdUpload" :showEdit="false" />
                    </div>

                  </b-col>

                </b-row>

              </div>

            </b-card>

          </b-col>

          
          <b-col md="12" class="mt-3">
            <b-button variant="primary" type="submit" :disabled="SubmitProcessing">{{ $t('submit') }}</b-button>
            <div v-once class="typo__p" v-if="SubmitProcessing">
              <div class="spinner sm spinner-primary mt-3"></div>
            </div>
          </b-col>
        </b-row>
      </b-form>
    </validation-observer>
  </div>
</template>


<script>
// import DatePicker from 'vue-persian-datetime-picker';
// import jMoment from 'moment-jalaali';



import VueUploadMultipleImage from "vue-upload-multiple-image";
import VueTagsInput from "@johmun/vue-tags-input";
import NProgress from "nprogress";
// import DatePicker from 'vue-persian-datetime-picker';
// import jMoment from 'moment-jalaali';

// import DatePicker from 'vue-persian-datetime-picker';
// import jMoment from "moment-jalaali";


export default {
  metaInfo: {
    title: "Create Product"
  },
  data() {
    return {
       // Set your default locale here
      currency: '',
      tag: "",
      len: 8,
      images: [],
      imageArray: [],
      change: false,
      isLoading: true,
      SubmitProcessing: false,
      data: new FormData(),
      categories: [],
      units: [],
      units_sub: [],
      brands: [],
      is_expiryDate: false,
      roles: {},
      variants: [],
      currency_id:"",
      currentIndex:0,
      currencies: [],
      saleUnit: [],

    //   useHejriExpiryDate: true,
      product: {
        name: "",
        code: "",
        Type_barcode: "CODE128",
        cost: "",
        price: "",
        brand_id: "",
        category_id: "",
        TaxNet: "0",
        tax_method: "1",
        unit_id: "",
        unit_sale_id: "",
        unit_purchase_id: "",
        stock_alert: "0",
        image: "",
        note: "",
        productExpiry:"",
        currentLocale: 'fa',
        is_product_unit_selected: false,

        // hejri_expiry_date: "",
        is_variant: false,
        // miladi_expiry_date:'',
        is_expiryDate: false,
        is_imei: false,
        not_selling: false,

      },
      code_exist: ""
    };
  },

  components: {
    VueUploadMultipleImage,
    VueTagsInput,
    // DatePicker
  },

  methods: {
    syncCreateProductValidationState() {
      if (this.$refs.Create_Product) {
        this.$refs.Create_Product.reset();
      }
      if (this.$refs.createProductCodeProvider) {
        this.$refs.createProductCodeProvider.validate(this.product.code);
      }
      if (this.$refs.createProductCategoryProvider && this.product.category_id) {
        this.$refs.createProductCategoryProvider.validate(this.product.category_id);
      }
      if (this.$refs.createProductBarcodeProvider) {
        this.$refs.createProductBarcodeProvider.validate(this.product.Type_barcode);
      }
      if (this.$refs.createProductTaxMethodProvider) {
        this.$refs.createProductTaxMethodProvider.validate(this.product.tax_method);
      }
    },

    getCurrencyByIndex(index) {
      if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
        return null;
      }
      const parsedIndex = Number.isInteger(index)
        ? index
        : parseInt(index, 10);
      const safeIndex = Number.isFinite(parsedIndex) ? parsedIndex : 0;
      return this.currencies[safeIndex] || this.currencies[0] || null;
    },

    getCurrencyCode(index) {
      const currency = this.getCurrencyByIndex(index);
      return currency && currency.code ? currency.code : "";
    },

    getCurrencyIndexById(currencyId) {
      if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
        return 0;
      }
      const parsedId = parseInt(currencyId, 10);
      if (!Number.isFinite(parsedId)) {
        return 0;
      }
      const index = this.currencies.findIndex(
        currency => parseInt(currency.id, 10) === parsedId
      );
      return index >= 0 ? index : 0;
    },

    swapCurrency() {
      if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
        return;
      }
      const nextIndex = (Number(this.currentIndex) + 1) % this.currencies.length;
      this.currentIndex = Number.isFinite(nextIndex) ? nextIndex : 0;
      const currentCurrency = this.getCurrencyByIndex(this.currentIndex);
      if (currentCurrency && currentCurrency.id) {
        this.currency_id = currentCurrency.id;
      }
    },
    // this.product.currentLocale

    // changeLocale(){

    //   if(this.product.currentLocale=="en"){
    //     this.useHejriExpiryDate=false;
    //   }
    //   else{
    //     this.useHejriExpiryDate=true;
    //   }


    // },
    //------------- Submit Validation Create Product
    Submit_Product() {

    //   this.product.productExpiry = '';

    //   if(this.product.currentLocale=="en"){
    //     this.product.productExpiry = this.miladi_expiry_date;
    //   }

    //   else {
    //     this.product.productExpiry = this.hejri_expiry_date;
    //   }
      // const formattedDate = jMoment(this.product.expiry_date).locale("en").format('YYYY-MM-DD');
      // console.log(formattedDate);
      if (!this.product.Type_barcode) {
        this.product.Type_barcode = "CODE128";
      }
      if (!this.product.tax_method) {
        this.product.tax_method = "1";
      } else {
        this.product.tax_method = String(this.product.tax_method);
      }
      if (this.product.unit_id) {
        if (!this.product.unit_sale_id) {
          this.product.unit_sale_id = this.product.unit_id;
        }
        if (!this.product.unit_purchase_id) {
          this.product.unit_purchase_id = this.product.unit_id;
        }
      }

      if (this.$refs.createProductCodeProvider) {
        this.$refs.createProductCodeProvider.validate(this.product.code);
      }
      if (this.$refs.createProductBarcodeProvider) {
        this.$refs.createProductBarcodeProvider.validate(this.product.Type_barcode);
      }
      if (this.$refs.createProductTaxMethodProvider) {
        this.$refs.createProductTaxMethodProvider.validate(this.product.tax_method);
      }

      this.$refs.Create_Product.validate().then(success => {
        if (!success) {
          this.makeToast(
            "danger",
            this.$t("Please_fill_the_form_correctly"),
            this.$t("Failed")
          );
        } else {

          this.Create_Product();
        }
      });
    },

    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },

    //------ Validation State
    getValidationState({ dirty, validated, valid = null }) {
      return dirty || validated ? valid : null;
    },

    //------Show Notification If Variant is Duplicate
    showNotifDuplicate() {
      this.makeToast(
        "warning",
        this.$t("VariantDuplicate"),
        this.$t("Warning")
      );
    },

    //------ Event upload Image Success
    uploadImageSuccess(formData, index, fileList, imageArray) {
      this.images = fileList;
    },

    //------ Event before Remove Image
    beforeRemove(index, done, fileList) {
      var remove = confirm("remove image");
      if (remove == true) {
        this.images = fileList;
        done();
      } else {
      }
    },

    //-------------- Product Get Elements
    GetElements() {
      axios
        .get("products/create")
        .then(response => {
          this.currencies = this.normalizeList(response.data.currencies, response.data.Currencies);
          this.currency = response.data.currency;
          const responseIndex = Number.isInteger(response.data.currentIndex)
            ? response.data.currentIndex
            : parseInt(response.data.currentIndex, 10);
          const indexFromId = this.getCurrencyIndexById(response.data.currency_id);
          if (Number.isFinite(responseIndex) && this.currencies[responseIndex]) {
            this.currentIndex = responseIndex;
          } else if (this.currencies[indexFromId]) {
            this.currentIndex = indexFromId;
          } else {
            this.currentIndex = 0;
          }
          this.categories = this.normalizeList(response.data.categories, response.data.Categories);
          this.brands = this.normalizeList(response.data.brands, response.data.Brands);
          this.units = this.normalizeList(response.data.units, response.data.Units);
          this.product.code = response.data.code ? String(response.data.code) : "";
          this.product.Type_barcode = this.product.Type_barcode || "CODE128";
          this.product.tax_method = this.product.tax_method ? String(this.product.tax_method) : "1";
          const fallbackCurrency = this.getCurrencyByIndex(this.currentIndex);
          this.currency_id =
            response.data.currency_id ||
            (fallbackCurrency && fallbackCurrency.id) ||
            this.currency_id;
          this.isLoading = false;
          this.is_expiryDate = response.data.is_expiryDate_set
          this.$nextTick(() => {
            this.syncCreateProductValidationState();
          });
          // this.is_product_unit_selected =false;
        })
        .catch(response => {
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        })
        .finally(() => {
          if (!this.categories || this.categories.length === 0) {
            this.fetchCategories();
          }

          if (!this.units || this.units.length === 0) {
            this.fetchUnits();
          }
        });
    },

    fetchCategories() {
      axios
        .get("categories?page=1&limit=1000")
        .then(response => {
          this.categories = this.normalizeList(response.data.categories, response.data.Categories);
        })
        .catch(() => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    fetchUnits() {
      axios
        .get("units?page=1&limit=1000")
        .then(response => {
          this.units = this.normalizeList(response.data.units, response.data.Units);
        })
        .catch(() => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    normalizeList(primaryList, fallbackList) {
      if (Array.isArray(primaryList)) {
        return primaryList;
      }
      if (primaryList && Array.isArray(primaryList.data)) {
        return primaryList.data;
      }
      if (Array.isArray(fallbackList)) {
        return fallbackList;
      }
      if (fallbackList && Array.isArray(fallbackList.data)) {
        return fallbackList.data;
      }
      return [];
    },

    //---------------------- Get Sub Units with Unit id ------------------------------\\
    Get_Units_SubBase(value) {
    axios
        .get("get_sub_units_by_base?id=" + value)
        .then(({ data }) => {
            this.units_sub = data.units;
            this.saleUnit = data.saleUnit;
        });

},

    //---------------------- Event Select Unit Product ------------------------------\\
    Selected_Unit(value) {
      // this.is_product_unit_selected=false;
      this.units_sub = [];
      this.product.unit_sale_id = "";
      this.product.unit_purchase_id = "";
      this.Get_Units_SubBase(value);
    },

    //------------------------------ Create new Product ------------------------------\\
    Create_Product() {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      var self = this;
      self.SubmitProcessing = true;
      self.data = new FormData();

      if (self.product.is_variant && self.variants.length <= 0) {
        self.product.is_variant = false;
      }
      // append objet product
      Object.entries(self.product).forEach(([key, value]) => {
        self.data.append(key, value);
      });

      // append array variants
      if (self.variants.length) {
        for (var i = 0; i < self.variants.length; i++) {
          self.data.append("variants[" + i + "]", self.variants[i].text);
        }
      }
      //append array images
      if (self.images.length > 0) {
        for (var k = 0; k < self.images.length; k++) {
          Object.entries(self.images[k]).forEach(([key, value]) => {
            self.data.append("images[" + k + "][" + key + "]", value);
          });
        }
      }

      if (!this.currency_id) {
        const fallbackCurrency = this.getCurrencyByIndex(this.currentIndex);
        if (fallbackCurrency && fallbackCurrency.id) {
          this.currency_id = fallbackCurrency.id;
        }
      }
      self.data.append('currency_id', this.currency_id)
      

      // Send Data with axios
      axios
        .post("products", self.data)
        .then(response => {

          // Complete the animation of theprogress bar.
          NProgress.done();

          self.SubmitProcessing = false;
          this.$router.push({ name: "index_products" });
          this.makeToast(
            "success",
            this.$t("Successfully_Created"),
            this.$t("Success")
          );
        })
        .catch(error => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          const codeErrors =
            error &&
            error.response &&
            error.response.data &&
            error.response.data.errors &&
            error.response.data.errors.code;
          if (Array.isArray(codeErrors) && codeErrors.length > 0) {
            self.code_exist = codeErrors[0];
          }
          const responseErrors =
            error &&
            error.response &&
            error.response.data &&
            error.response.data.errors;
          if (responseErrors && typeof responseErrors === "object") {
            const firstKey = Object.keys(responseErrors)[0];
            const firstMessage = Array.isArray(responseErrors[firstKey])
              ? responseErrors[firstKey][0]
              : responseErrors[firstKey];
            if (firstMessage) {
              this.makeToast("danger", String(firstMessage), this.$t("Failed"));
            } else {
              this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
            }
          } else {
            this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
          }
          self.SubmitProcessing = false;
        });
    }
  }, //end Methods

  computed: {
    // dateModel: {
    //   get() {
    //     // Use hejri_expiry_date if useHejriExpiryDate is true, otherwise use another date property
    //     return this.useHejriExpiryDate ? this.hejri_expiry_date :  this.miladi_expiry_date /* another date property */;
    //   },
    //   set(value) {
    //     // Set hejri_expiry_date if useHejriExpiryDate is true, otherwise set another date property
    //     if (this.useHejriExpiryDate) {
    //      this.hejri_expiry_date= value;

    //     } else {
    //      this.miladi_expiry_date= jMoment(value, 'jYYYY/jM/jD').format('YYYY/MM/DD');

    //     }
    //   },
    // },
  },

  //-----------------------------Created function-------------------

  created: function () {
    this.GetElements();
    // jMoment.updateLocale(this.product.currentLocale, {
    //   jMonths: ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
    //   jMonthsShort: ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
    // });
    // this.changeLocale();
  },

};
</script>
