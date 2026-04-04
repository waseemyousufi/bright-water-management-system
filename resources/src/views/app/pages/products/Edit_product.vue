<template>
  <div class="main-content">
    <breadcumb :page="'Update Product'" :folder="$t('Products')" />
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <validation-observer ref="Edit_Product" v-if="!isLoading">
      <b-form @submit.prevent="Submit_Product" enctype="multipart/form-data">
        <b-row>
          <b-col md="8" class="mb-2">
            <b-card>
              <b-card-body>
                <b-row>
                  <!-- name -->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductNameProvider" name="name" :rules="{ required: true, min: 3, max: 55 }"
                      v-slot="validationContext">
                      <b-form-group :label="$t('Name_product') + ' ' + '*'">
                        <b-form-input :state="getValidationState(validationContext)" aria-describedby="name-feedback"
                          label="name" :placeholder="$t('Enter_Name_Product')" v-model="product.name"
                          @input="validationContext.validate"></b-form-input>
                        <b-form-invalid-feedback id="name-feedback">{{ validationContext.errors[0]
                        }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Code Product"-->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductCodeProvider" name="Code Product" :rules="{ required: true }" v-slot="validationContext">
                      <b-form-group :label="$t('CodeProduct') + ' ' + '*'">
                        <div class="input-group">
                          <input :state="getValidationState(validationContext)" aria-describedby="CodeProduct-feedback"
                            type="text" class="form-control" v-model="product.code"
                            @input="validationContext.validate($event.target.value)">

                          <b-form-invalid-feedback id="CodeProduct-feedback">{{ validationContext.errors[0]
                          }}</b-form-invalid-feedback>
                        </div>
                        <span>{{ $t('Scan_your_barcode_and_select_the_correct_symbology_below') }}</span>
                        <b-alert show variant="danger" class="error mt-1" v-if="code_exist != ''">{{ code_exist
                        }}</b-alert>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Category -->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductCategoryProvider" name="category" :rules="{ required: true }" v-slot="validationContext">
                      <b-form-group :label="$t('Categorie') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!validationContext.errors.length }"
                          :state="getValidationState(validationContext)" :reduce="label => label.value"
                          :placeholder="$t('Choose_Category')" v-model="product.category_id"
                          :options="categories.map(categories => ({ label: categories.name, value: categories.id }))"
                          @input="validationContext.validate" />
                        <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Brand  -->
                  <b-col md="6" class="mb-2">
                    <b-form-group :label="$t('Brand')">
                      <v-select :placeholder="$t('Choose_Brand')" :reduce="label => label.value"
                        v-model="product.brand_id"
                        :options="brands.map(brands => ({ label: brands.name, value: brands.id }))" />
                    </b-form-group>
                  </b-col>

                  <!-- Barcode Symbology  -->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductBarcodeProvider" name="Barcode Symbology" :rules="{ required: true }" v-slot="validationContext">
                      <b-form-group :label="$t('BarcodeSymbology') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!validationContext.errors.length }"
                          :state="getValidationState(validationContext)" v-model="product.Type_barcode"
                          :reduce="label => label.value" :placeholder="$t('Choose_Symbology')" :options="[
                            { label: 'Code 128', value: 'CODE128' },
                            { label: 'Code 39', value: 'CODE39' },
                            { label: 'EAN8', value: 'EAN8' },
                            { label: 'EAN13', value: 'EAN13' },
                            { label: 'UPC', value: 'UPC' },
                          ]" @input="validationContext.validate"></v-select>
                        <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Product Cost -->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductCostProvider" name="Product Cost" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                      v-slot="validationContext">
                      <b-form-group :label="$t('ProductCost') + ' ' + '*'">
                        <b-form-input :state="getValidationState(validationContext)"
                          aria-describedby="ProductCost-feedback" label="Cost" :placeholder="$t('Enter_Product_Cost')"
                          v-model="product.cost" @input="validationContext.validate"></b-form-input>
                        <b-input-group-append style="position: absolute; inset-inline-end: 0; top: 0;"  @click="swapCurrency">
                          <b-button variant="primary">
                            <span>
                              {{ currencies[currentIndex].code}}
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
                    <validation-provider ref="editProductPriceProvider" name="Product Price" :rules="{ required: true, regex: /^\d*\.?\d*$/ }"
                      v-slot="validationContext">
                      <b-form-group :label="$t('ProductPrice') + ' ' + '*'">
                        <b-form-input :state="getValidationState(validationContext)"
                          aria-describedby="ProductPrice-feedback" label="Price" :placeholder="$t('Enter_Product_Price')"
                          v-model="product.price" @input="validationContext.validate"></b-form-input>
                        <b-input-group-append style="position: absolute; inset-inline-end: 0; top: 0;" @click="swapCurrency">
                          <b-button variant="primary">
                            <span>
                              {{ currencies[currentIndex].code}}
                              <!-- <i class="i-Add-User"></i> -->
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
                    <validation-provider ref="editProductUnitProvider" name="Unit Product" :rules="{ required: true }" v-slot="{ valid, errors, validate }">
                      <b-form-group :label="$t('UnitProduct') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!errors.length }"
                          :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_id" class="required"
                          required @input="value => { Selected_Unit(value); validate(value); }" :placeholder="$t('Choose_Unit_Product')"
                          :reduce="label => label.value"
                          :options="units.map(units => ({ label: units.name, value: units.id }))"
                          :disabled="true" />
                        <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Unit Sale -->
                  <b-col md="6" class="mb-2">
                    <validation-provider ref="editProductSaleUnitProvider" name="Unit Sale" :rules="{ required: true }" v-slot="{ valid, errors, validate }">
                      <b-form-group :label="$t('UnitSale') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!errors.length }"
                          :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_sale_id"
                          :placeholder="$t('Choose_Unit_Sale')" :reduce="label => label.value"
                          :options="units_sub.map(units_sub => ({ label: units_sub.name, value: units_sub.id }))"
                          :disabled="true"
                          @input="validate"
                           />
                        <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Unit Purchase -->
                  <b-col md="6" class="mb-2" >
                    <validation-provider ref="editProductPurchaseUnitProvider" name="Unit Purchase" :rules="{ required: true }" v-slot="{ valid, errors, validate }">
                      <b-form-group :label="$t('UnitPurchase') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!errors.length }"
                          :state="errors[0] ? false : (valid ? true : null)" v-model="product.unit_purchase_id"
                          :placeholder="$t('Choose_Unit_Purchase')" :reduce="label => label.value"
                          :options="units_sub.map(units_sub => ({ label: units_sub.name, value: units_sub.id }))"
                          :disabled="true"
                          @input="validate"
                          />
                        <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Stock Alert -->
                  <b-col md="6" class="mb-2">
                    <validation-provider name="Stock Alert" :rules="{ regex: /^\d*\.?\d*$/ }" v-slot="validationContext">
                      <b-form-group :label="$t('StockAlert')">
                        <b-form-input :state="getValidationState(validationContext)"
                          aria-describedby="StockAlert-feedback" label="Stock alert"
                          :placeholder="$t('Enter_Stock_alert')" v-model="product.stock_alert"></b-form-input>
                        <b-form-invalid-feedback id="StockAlert-feedback">{{ validationContext.errors[0]
                        }}</b-form-invalid-feedback>
                      </b-form-group>
                    </validation-provider>
                  </b-col>

                  <!-- Order Tax -->
                  <b-col md="6" class="mb-2">
                    <validation-provider name="Order Tax" :rules="{ regex: /^\d*\.?\d*$/ }" v-slot="validationContext">
                      <b-form-group :label="$t('OrderTax')">
                        <div class="input-group">
                          <input :state="getValidationState(validationContext)" aria-describedby="OrderTax-feedback"
                            v-model.number="product.TaxNet" type="text" class="form-control">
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
                    <validation-provider ref="editProductTaxMethodProvider" name="Tax Method" :rules="{ required: true }" v-slot="{ valid, errors, validate }">
                      <b-form-group :label="$t('TaxMethod') + ' ' + '*'">
                        <v-select :class="{ 'is-invalid': !!errors.length }"
                          :state="errors[0] ? false : (valid ? true : null)" v-model="product.tax_method"
                          :reduce="label => label.value" :placeholder="$t('Choose_Method')" :options="[
                            { label: 'Exclusive', value: '1' },
                            { label: 'Inclusive', value: '2' }
                          ]" @input="validate"></v-select>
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
                          <input type="checkbox" v-model="product.is_expire_date">
                          <h5>{{ $t('Product_Has_Expiry_date') }}</h5>
                          <span class="checkmark"></span>
                        </label>
                      </div>
                    </ValidationProvider>
                    <!-- <b-col md="6 mb-2"  v-show="product.is_expire_date">

                      <div style="display: flex;align-items: center; justify-content: center; width:100%;">




                        <date-picker v-model="dateModel" :locale="currentLocale"  style="width:100%" @change="handleDateChange"></date-picker>


                        <select v-model="currentLocale" @change="changeLocale" style="padding:.4em">

                          <option value="en"> Milade </option>

                          <option value="fa"> Hijre </option>

                        </select>

                      </div>
                      <span class="badge badge-danger">Expiry date: {{ product.expiry_date }}</span> -->

                    <!-- </b-col> -->
                  </b-col>
                  <!-- v-show="product.is_expiryDate" -->

                  <!-- Expiry Date end here -->

                  <!-- Multiple Variants -->
                  <b-col md="12 mb-2">
                    <div class="form-check">
                      <label class="checkbox checkbox-outline-primary">
                        <input type="checkbox" v-model="product.is_variant">
                        <h5>{{ $t('ProductHasMultiVariants') }}</h5>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </b-col>
                  <b-col md="12 mb-5" v-show="product.is_variant">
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
              </b-card-body>
            </b-card>
          </b-col>
          <b-col md="4">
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
import VueUploadMultipleImage from "vue-upload-multiple-image";
import VueTagsInput from "@johmun/vue-tags-input";
import NProgress from "nprogress";

// import DatePicker from 'vue-persian-datetime-picker';
// import jMoment from "moment-jalaali";

export default {
  metaInfo: {
    title: "Edit Product"
  },
  data() {
    return {
      tag: "",
      len: 8,
      images: [],
      imageArray: [],
      change: false,
      isLoading: true,
      SubmitProcessing: false,
      data: new FormData(),
      categories: [],
      Subcategories: [],
      units: [],
      units_sub: [],
      brands: [],
      roles: {},
      variants: [],
      currentIndex: 0,
      currencies:[],
    //   useHejriExpiryDate: true,
      editProduct: {},
      is_date_changed: false,
      // hejri_expiry_date: '',
      // miladi_expiry_date: '',
      currency_id:"",
      is_expiryDate_set:false,

    //   currentLocale: "fa",

      product: {
        TaxNet: "",
        Type_barcode: "",
        productExpiry: "",
        brand_id: "",
        category_id: "",
        code: "",
        cost: "",
        currency: "",
        expiry_date: "",
        expiry_date_type: "",
        id: "",
        image: "",
        is_expire_date: false,
        is_imei: false,
        is_variant: false,


        name: "",
        not_selling: false,
        note: "",
        price: "",
        stock_alert: "",
        tax_method: "1",
        unit_id: "",
        unit_purchase_id: "",
        unit_sale_id: "",

        // expiry_date_type: 'fa',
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
    syncValidationState() {
      if (this.$refs.Edit_Product) {
        this.$refs.Edit_Product.reset();
      }
      if (this.$refs.editProductNameProvider) {
        this.$refs.editProductNameProvider.validate(this.product.name);
      }
      if (this.$refs.editProductCodeProvider) {
        this.$refs.editProductCodeProvider.validate(this.product.code);
      }
      if (this.$refs.editProductCategoryProvider) {
        this.$refs.editProductCategoryProvider.validate(this.product.category_id);
      }
      if (this.$refs.editProductBarcodeProvider) {
        this.$refs.editProductBarcodeProvider.validate(this.product.Type_barcode);
      }
      if (this.$refs.editProductCostProvider) {
        this.$refs.editProductCostProvider.validate(this.product.cost);
      }
      if (this.$refs.editProductPriceProvider) {
        this.$refs.editProductPriceProvider.validate(this.product.price);
      }
      if (this.$refs.editProductUnitProvider) {
        this.$refs.editProductUnitProvider.validate(this.product.unit_id);
      }
      if (this.$refs.editProductSaleUnitProvider) {
        this.$refs.editProductSaleUnitProvider.validate(this.product.unit_sale_id);
      }
      if (this.$refs.editProductPurchaseUnitProvider) {
        this.$refs.editProductPurchaseUnitProvider.validate(this.product.unit_purchase_id);
      }
      if (this.$refs.editProductTaxMethodProvider) {
        this.$refs.editProductTaxMethodProvider.validate(this.product.tax_method);
      }
    },

    swapCurrency() {
            this.currentIndex =
                (this.currentIndex + 1) % this.currencies.length;
            // console.log(this.currencies[this.currentIndex]);

            this.currency_id =
                this.currencies[this.currentIndex].id;


                console.log(this.currency_id);



        },
    // changeLocale() {

    //   if (this.currentLocale == "en") {
    //     this.useHejriExpiryDate = false;
    //   }
    //   else {
    //     this.useHejriExpiryDate = true;
    //   }
    // },

    handleDateChange(){

      this.is_date_changed=true;
    },
    //------------- Submit Validation Update Product
    Submit_Product() {

    //   this.product.productExpiry = '';

    //   if (this.currentLocale == "en") {
    //     this.product.productExpiry = this.miladi_expiry_date;
    //   }
    //   else {
    //     this.product.productExpiry = this.hejri_expiry_date;
    //   }
    //   this.product.currentLocale = this.currentLocale;
      this.product.is_date_changed = this.is_date_changed;

      // console.log(this.product);
      this.$refs.Edit_Product.validate().then(success => {
        if (!success) {
          this.makeToast(
            "danger",
            this.$t("Please_fill_the_form_correctly"),
            this.$t("Failed")
          );
        } else {
          this.Update_Product();
        }
      });
    },

    //------ Validation state fields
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

    //------Show Notification If Variant is Duplicate
    showNotifDuplicate() {
      this.makeToast(
        "warning",
        this.$t("VariantDuplicate"),
        this.$t("Warning")
      );
    },



    //------ event upload Image Success
    uploadImageSuccess(formData, index, fileList, imageArray) {
      this.images = fileList;
    },

    //------ event before Remove image
    beforeRemove(index, done, fileList) {
      var remove = confirm("remove image");
      if (remove == true) {
        this.images.splice(index, 1);
        done();
      } else {
      }
    },

    //---------------------------------------Get Product Elements ------------------------------\\
    GetElements() {
      let id = this.$route.params.id;
      axios
        .get(`products/${id}/edit`)
        .then(response => {

          console.log(response.data);


          this.product = {
            ...this.product,
            ...response.data.product,
            Type_barcode: response.data.product.Type_barcode || "CODE128",
            tax_method:
              response.data.product.tax_method === null ||
              response.data.product.tax_method === undefined
                ? "1"
                : String(response.data.product.tax_method)
          };
          this.currencies = response.data.currencies;
          this.currentIndex = response.data.currentIndex;
          this.variants = response.data.product.ProductVariant;
          this.images = response.data.product.images;
          this.categories = response.data.categories;
          this.brands = response.data.brands;
          this.units = response.data.units;
          this.units_sub = response.data.units_sub;
          this.Subcategories = response.data.Subcategories;
          this.currency_id = response.data.currency_id;
          this.isLoading = false;
          this.is_expiryDate_set = response.data.is_expiryDate_set;
          this.$nextTick(() => {
            this.syncValidationState();
          });

        })
        .catch(response => {
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
      // console.log(this.product);
    },

    //---------------------- Get Sub Units with Unit id ------------------------------\\
    Get_Units_SubBase(value) {
      axios
        .get("get_sub_units_by_base?id=" + value)
        .then(({ data }) => (this.units_sub = data));
    },

    //---------------------- Event Select Unit Product ------------------------------\\
    Selected_Unit(value) {
      this.units_sub = [];
      this.product.unit_sale_id = "";
      this.product.unit_purchase_id = "";
      this.Get_Units_SubBase(value);
    },

    //------------------------------ Update Product ------------------------------\\
    Update_Product() {
      NProgress.start();
      NProgress.set(0.1);
      var self = this;
      self.SubmitProcessing = true;
      if (self.product.is_variant && self.variants.length <= 0) {
        self.product.is_variant = false;
      }

      // append objet product
      Object.entries(self.product).forEach(([key, value]) => {
        self.data.append(key, value);
      });

      //append array variants
      if (self.variants.length) {
        for (var i = 0; i < self.variants.length; i++) {
          Object.entries(self.variants[i]).forEach(([key, value]) => {
            self.data.append("variants[" + i + "][" + key + "]", value);
          });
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

      self.data.append("_method", "put");
      self.data.append('currency_id', this.currency_id);

      //send Data with axios
      axios
        .post("products/" + this.product.id, self.data)
        .then(response => {
          NProgress.done();
          self.SubmitProcessing = false;
          this.$router.push({ name: "index_products" });
          this.makeToast(
            "success",
            this.$t("Successfully_Updated"),
            this.$t("Success")
          );
        })
        .catch(error => {
          const codeErrors =
            (error && error.errors && error.errors.code) ||
            (error &&
              error.response &&
              error.response.data &&
              error.response.data.errors &&
              error.response.data.errors.code);
          if (Array.isArray(codeErrors) && codeErrors.length > 0) {
            self.code_exist = codeErrors[0];
          }
          NProgress.done();
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
          self.SubmitProcessing = false;
        });
    }
  }, //end Methods
  computed: {
    // dateModel: {
    //   get() {
    //     return this.useHejriExpiryDate ? this.hejri_expiry_date : this.miladi_expiry_date /* another date property */;
    //   },
    //   set(value) {
    //     if (this.useHejriExpiryDate) {
    //       this.hejri_expiry_date = value;

    //     } else {
    //       this.miladi_expiry_date =
    //       jMoment(value, 'jYYYY/jM/jD').format('YYYY/MM/DD');

    //       value;


    //     }
    //   },
    // },
  },

  //-----------------------------Created function-------------------

  created: function () {

    this.GetElements();
    // console.log(this.product.expiry_date_type, 'fa');


    // jMoment.updateLocale(this.currentLocale, {
    //   jMonths: ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
    //   jMonthsShort: ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
    // });

    this.imageArray = [];

    this.images = [];
  },
};
</script>

