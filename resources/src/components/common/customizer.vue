<template>
  <div>
    <div class="customizer" :class="{ open: isOpen }">
      <div class="handle" @click="isOpen = !isOpen">
        <i class="i-Gear spin"></i>
      </div>

      <vue-perfect-scrollbar :settings="{ suppressScrollX: true, wheelPropagation: false }"
        class="customizer-body ps rtl-ps-none">

        <!-- currency changer start here  -->
        <div class>
          <div class="card-header">
            <p class="mb-0">Base Currency is US Dollor</p>
          </div>
          <validation-observer ref="currencyForm">
            <b-form @submit.prevent="SubmitCurrencyForm">
              <div class="card-body">

                <validation-provider name="rate" :rules="{ required: true }" v-slot="validationContext">
                  <!-- Use v-for to repeat the structure 4 times -->
                  <div v-for="index in currencies" :key="index">
                    <div style="display: flex; align-items: center; gap:1em ;">

                      <div class="form-group" style="width:30%">
                        <label for="toCurrency">{{ index.name }}</label>
                      </div>
                      <b-form-invalid-feedback id="Code-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>

                      <div class="form-group" style="width:50%">
                        <!-- <label for="rate">Rate</label> -->
                        <!-- <input type="text" class="w-100" id="rate" v-model="rate" /> -->
                        <b-form-input label="rate" :state="getValidationState(validationContext)" placeholder="Enter rate"
                          v-model="index.rate"></b-form-input>
                      </div>

                      <b-form-invalid-feedback id="Name-feedback">{{ validationContext.errors[0]
                      }}</b-form-invalid-feedback>
                    </div>

                  </div>

                </validation-provider>

                <b-button variant="primary" type="submit">{{ $t('submit') }}</b-button>
              </div>
            </b-form>
            
          </validation-observer>
          <!-- <b-button variant="danger" type="button" @click="clearCurrentRate">Clear Current rate</b-button> -->

        </div>
        <!-- currency changer end here -->

        <!-- RTL toggle intentionally hidden -->

        <div class>
          <div class="card-header">
            <p class="mb-0">Dark Mode</p>
          </div>

          <div class="card-body">
            <label class="switch switch-primary mr-3 mt-2" v-b-popover.hover.left="'Dark Mode'">
              <input
                type="checkbox"
                :checked="getThemeMode.dark"
                @change="onThemeModeChange"
              />
              <span class="slider"></span>
            </label>
          </div>
        </div>

        <div class>
          <div class="card-header">
            <p class="mb-0">Language</p>
          </div>

          <div class="card-body">
            <div class="menu-icon-language">
              <a @click="SetLocal('en')">
                English
              </a>
              <a @click="SetLocal('fa')">
                 Dari
              </a>
              <a @click="SetLocal('pa')">
                 pashto
              </a>
              <!-- <a @click="SetLocal('fr')">
                <i title="fr" class="flag-icon flag-icon-squared flag-icon-fr"></i>
                <span class="title-lang">French</span>
              </a>
              <a @click="SetLocal('ar')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-sa"></i>
                <span class="title-lang">Arabic</span>
              </a>
              <a @click="SetLocal('tur')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-tr"></i>
                <span class="title-lang">Turkish</span>
              </a>

              <a @click="SetLocal('sm_ch')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-cn"></i>
                <span class="title-lang">Simplified Chinese</span>
              </a>

              <a @click="SetLocal('thai')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-th"></i>
                <span class="title-lang">Thaï</span>
              </a>

              <a @click="SetLocal('hn')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-in"></i>
                <span class="title-lang">Hindi</span>
              </a>

              <a @click="SetLocal('de')">
                <i title="de" class="flag-icon flag-icon-squared flag-icon-de"></i>
                <span class="title-lang">German</span>
              </a>
              <a @click="SetLocal('es')">
                <i title="es" class="flag-icon flag-icon-squared flag-icon-es"></i>
                <span class="title-lang">Spanish</span>
              </a>
              <a @click="SetLocal('it')">
                <i title="it" class="flag-icon flag-icon-squared flag-icon-it"></i>
                <span class="title-lang">Italien</span>
              </a>
              <a @click="SetLocal('Ind')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-id"></i>
                <span class="title-lang">Indonesian</span>
              </a>

              <a @click="SetLocal('tr_ch')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-cn"></i>
                <span class="title-lang">Traditional Chinese</span>
              </a>

              <a @click="SetLocal('ru')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-ru"></i>
                <span class="title-lang">Russian</span>
              </a>

              <a @click="SetLocal('vn')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-vn"></i>
                <span class="title-lang">Vietnamese</span>
              </a>
              <a @click="SetLocal('kr')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-kr"></i>
                <span class="title-lang">Korean</span>
              </a>
           
              <a @click="SetLocal('ba')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-bd"></i>
                <span class="title-lang">Bangla</span>
              </a>

              <a @click="SetLocal('br')">
                <i title="pt" class="flag-icon flag-icon-squared flag-icon-pt"></i>
                <span class="title-lang">Portuguese</span>
              </a> -->

            </div>
          </div>
        </div>
      </vue-perfect-scrollbar>
    </div>
  </div>
</template>

<script>
import { mapGetters, mapActions } from "vuex";

export default {
  data() {
    return {
      currencies: [],
      selectedCurrency: {
        toCurrency: ''
      },
      rate: '',                  // Input field for rate
      isOpen: false,
      langs: [
        "en",
        'fa',
        "fr",
        "pa",
        "ar",
        "de",
        "es",
        "it",
        "Ind",
        "thai",
        "tr_ch",
        "sm_ch",
        "tur",
        "ru",
        "hn",
        "vn",
        "kr",
        "ba",
        "br",
      ],

    };
  },

  computed: {
    ...mapGetters(["getThemeMode", "getcompactLeftSideBarBgColor"]),
  },

  methods: {
    ...mapActions([
      "changeThemeRtl",
      "changeThemeLayout",
      "setThemeMode",
      "changecompactLeftSideBarBgColor",
    ]),

    onThemeModeChange(event) {
      const checked = event && event.target ? event.target.checked : false;
      this.setThemeMode(checked);
    },

    async SetLocal(locale) {
      const selectedLanguage = await this.$store.dispatch("language/setLanguage", locale);
      this.$i18n.locale = selectedLanguage;
      Fire.$emit("ChangeLanguage");
    },

    // ------------------------get currency start here----------------------------------------
    getCurrency() {
      axios.get('getCurrencyCustomizer')
        .then(response => {
          this.currencies = response.data.currencies;



        }).catch(error => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        })
    },


    async SubmitCurrencyForm() {
      // console.log(this.currencies);
      // const success = await this.$refs.currencyForm.validate();

      // if (!success) {
      //   this.makeToast(
      //     "danger",
      //     this.$t("Please_fill_the_form_correctly"),
      //     this.$t("Failed")
      //   );
      // } else {
        this.createCurrencyChanger();

      // }
    },

    createCurrencyChanger() {
      axios.post('createCurrencyChanger', {
        currencies: this.currencies,
      })
        .then(response => {
          this.makeToast("success", this.$t("Success"), this.$t("Currency_changed"));
          // window.location.reload();
      
        }).catch(error => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        })
    }


    ,
    //---- Validation State Form
    getValidationState(validationContext) {
      return validationContext.errors.length === 0 ? null : false;
    },
    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },

    // clear current rate
    clearCurrentRate() {
      axios.get('clearCurrentRate').then(response => {

        this.makeToast("success", this.$t("Success"), this.$t("Rate_cleared"));

      }).catch(error => {




      })

    },

  },
  created: function () {
    this.getCurrency()

  }
};
</script>

<style lang="scss" scoped></style>
