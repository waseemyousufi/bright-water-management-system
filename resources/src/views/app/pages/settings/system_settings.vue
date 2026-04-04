<template>
    <div class="main-content">
        <breadcumb :page="$t('SystemSettings')" :folder="$t('Settings')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <!-- System Settings -->
        <validation-observer ref="form_setting" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Setting">
                <b-row>
                    <b-col lg="12" md="12" sm="12">
                        <b-card no-body :header="$t('SystemSettings')">
                            <b-card-body>
                                <b-row>
                                    <!-- Default Currency -->
                                    <b-col lg="4" md="4" sm="12">
                                        <b-form-group
                                            :label="$t('DefaultCurrency')"
                                        >
                                        <!-- :disabled="true" -->
                                            <v-select
                                                v-model="setting.currency_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Currency')
                                                "
                                                :options="
                                                    currencies.map(
                                                        (currencies) => ({
                                                            label: currencies.name,
                                                            value: currencies.id,
                                                        })
                                                    )
                                                "
                                            />
                                        </b-form-group>
                                    </b-col>

                                    <!-- Email  -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="Email"
                                            :rules="{ required: true }"
                                            ref="Email"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('DefaultEmail') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Email-feedback"
                                                    :aria-label="$t('DefaultEmail')"
                                                    :placeholder="
                                                        $t('DefaultEmail')
                                                    "
                                                    v-model="setting.email"
                                                    @input="validationContext.validate"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="Email-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- - Logo -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="Logo"
                                            ref="Logo"
                                            rules="mimes:image/*|size:200"
                                         v-slot="{
                                                    validate,
                                                    valid,
                                                    errors,
                                                }">
                                            <b-form-group
                                                :label="$t('ChangeLogo')"
                                            >
                                                <b-form-file
                                                    :state="
                                                        errors[0]
                                                            ? false
                                                            : valid
                                                            ? true
                                                            : null
                                                    "
                                                    :class="{
                                                        'is-invalid':
                                                            !!errors.length,
                                                    }"
                                                    :placeholder="$t('No_file_chosen')"
                                                    :browse-text="$t('Choose_File')"
                                                    :aria-label="$t('ChangeLogo')"
                                                    @input="onFileSelected"
                                                />
                                                <b-form-invalid-feedback
                                                    id="Logo-feedback"
                                                    >{{
                                                        errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Company Name  -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="Company Name"
                                            :rules="{ required: true }"
                                            ref="CompanyName"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('CompanyName') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Company-feedback"
                                                    :aria-label="$t('CompanyName')"
                                                    :placeholder="
                                                        $t('CompanyName')
                                                    "
                                                    v-model="
                                                        setting.CompanyName
                                                    "
                                                    @input="validationContext.validate"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="Company-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Company Phone  -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="Company Phone"
                                            :rules="{ required: true }"
                                            ref="CompanyPhone"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('CompanyPhone') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Phone-feedback"
                                                    :aria-label="$t('CompanyPhone')"
                                                    :placeholder="
                                                        $t('CompanyPhone')
                                                    "
                                                    v-model="
                                                        setting.CompanyPhone
                                                    "
                                                    @input="validationContext.validate"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="Phone-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- developed by -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="developed by"
                                            :rules="{ required: true }"
                                            ref="DevelopedBy"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('developed_by') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="developed_by-feedback"
                                                    v-model="
                                                        setting.developed_by
                                                    "
                                                    class="form-control"
                                                    @input="validationContext.validate"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="developed_by-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Footer -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="footer"
                                            :rules="{ required: true }"
                                            ref="Footer"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('footer') + ' ' + '*'
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="footer-feedback"
                                                    v-model="setting.footer"
                                                    class="form-control"
                                                    @input="validationContext.validate"
                                                ></b-form-input>
                                                <b-form-invalid-feedback
                                                    id="footer-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Default Language -->
                                    <b-col lg="4" md="4" sm="12">
                                        <validation-provider
                                            name="DefaultLanguage"
                                            :rules="{ required: true }"
                                            ref="DefaultLanguage"
                                         v-slot="{ valid, errors, validate, touched }">
                                            <b-form-group
                                                :label="
                                                    $t('DefaultLanguage') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <v-select
                                                    :class="{
                                                        'is-invalid':
                                                            !!errors.length,
                                                    }"
                                                    :state="
                                                        errors[0]
                                                            ? false
                                                            : valid
                                                            ? true
                                                            : null
                                                    "
                                                    v-model="
                                                        setting.default_language
                                                    "
                                                    :reduce="
                                                        (label) => label.value
                                                    "
                                                    :placeholder="
                                                        $t('DefaultLanguage')
                                                    "
                                                    @input="validate"
                                                    :options="[
                                                        {
                                                            label: $t('Language_English'),
                                                            value: 'en',
                                                        },
                                                        {
                                                            label: $t('Language_Dari'),
                                                            value: 'fa',
                                                        },
                                                        {
                                                            label: $t('Language_Pashto'),
                                                            value: 'pa',
                                                        },
                                                        {
                                                            label: $t('Language_French'),
                                                            value: 'fr',
                                                        },
                                                        {
                                                            label: $t('Language_Arabic'),
                                                            value: 'ar',
                                                        },
                                                        {
                                                            label: $t('Language_Turkish'),
                                                            value: 'tur',
                                                        },
                                                        {
                                                            label: $t('Language_Simplified_Chinese'),
                                                            value: 'sm_ch',
                                                        },
                                                        {
                                                            label: $t('Language_Thai'),
                                                            value: 'thai',
                                                        },
                                                        {
                                                            label: $t('Language_Hindi'),
                                                            value: 'hn',
                                                        },
                                                        {
                                                            label: $t('Language_German'),
                                                            value: 'de',
                                                        },
                                                        {
                                                            label: $t('Language_Spanish'),
                                                            value: 'es',
                                                        },
                                                        {
                                                            label: $t('Language_Italian'),
                                                            value: 'it',
                                                        },
                                                        {
                                                            label: $t('Language_Indonesian'),
                                                            value: 'Ind',
                                                        },
                                                        {
                                                            label: $t('Language_Traditional_Chinese'),
                                                            value: 'tr_ch',
                                                        },
                                                        {
                                                            label: $t('Language_Russian'),
                                                            value: 'ru',
                                                        },
                                                        {
                                                            label: $t('Language_Vietnamese'),
                                                            value: 'vn',
                                                        },
                                                        {
                                                            label: $t('Language_Korean'),
                                                            value: 'kr',
                                                        },
                                                        {
                                                            label: $t('Language_Bangla'),
                                                            value: 'ba',
                                                        },
                                                        {
                                                            label: $t('Language_Portuguese'),
                                                            value: 'br',
                                                        },
                                                    ]"
                                                ></v-select>
                                                <b-form-invalid-feedback
                                                    v-if="(formSubmitted || touched) && errors[0]"
                                                >{{ errors[0] }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <!-- Default Customer -->
                                    <b-col lg="4" md="4" sm="12">
                                        <b-form-group
                                            :label="$t('DefaultCustomer')"
                                        >
                                            <v-select
                                                v-model="setting.client_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Customer')
                                                "
                                                :options="
                                                    clients.map((clients) => ({
                                                        label: clients.name,
                                                        value: clients.id,
                                                    }))
                                                "
                                            />
                                        </b-form-group>
                                    </b-col>

                                    <!-- Default Warehouse -->
                                    <b-col lg="4" md="4" sm="12">
                                        <b-form-group
                                            :label="$t('DefaultWarehouse')"
                                        >
                                            <v-select
                                                v-model="setting.warehouse_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Warehouse')
                                                "
                                                :options="
                                                    warehouses.map(
                                                        (warehouses) => ({
                                                            label: warehouses.name,
                                                            value: warehouses.id,
                                                        })
                                                    )
                                                "
                                            />
                                        </b-form-group>
                                    </b-col>

                                    <!-- Default SMS Gateway -->
                                    <b-col lg="4" md="4" sm="12">
                                        <b-form-group
                                            :label="$t('Default_SMS_Gateway')"
                                        >
                                            <v-select
                                                v-model="setting.sms_gateway"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_SMS_Gateway')
                                                "
                                                :options="
                                                    sms_gateway.map(
                                                        (sms_gateway) => ({
                                                            label: sms_gateway.title,
                                                            value: sms_gateway.id,
                                                        })
                                                    )
                                                "
                                            />
                                        </b-form-group>
                                    </b-col>

                                    <!-- Time_Zone -->
                                    <b-col lg="4" md="4" sm="12">
                                        <b-form-group :label="$t('Time_Zone')">
                                            <v-select
                                                @input="Selected_Time_Zone"
                                                :placeholder="$t('Time_Zone')"
                                                v-model="setting.timezone"
                                                :reduce="(label) => label.value"
                                                :options="
                                                    zones_array.map(
                                                        (zones_array) => ({
                                                            label: zones_array.label,
                                                            value: zones_array.zone,
                                                        })
                                                    )
                                                "
                                            >
                                            </v-select>
                                        </b-form-group>
                                    </b-col>

                                    <!-- Company Adress -->
                                    <b-col lg="12" md="12" sm="12">
                                        <validation-provider
                                            name="Adress"
                                            :rules="{ required: true }"
                                            ref="Address"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('Adress') + ' ' + '*'
                                                "
                                            >
                                                <textarea
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Adress-feedback"
                                                    v-model="
                                                        setting.CompanyAdress
                                                    "
                                                    class="form-control"
                                                    :placeholder="
                                                        $t('Afewwords')
                                                    "
                                                    @input="validationContext.validate"
                                                ></textarea>
                                                <b-form-invalid-feedback
                                                    id="Adress-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <b-col md="2" sm="2" class="mt-4 mb-4">
                                        <label
                                            class="checkbox checkbox-primary mb-3"
                                            ><input
                                                type="checkbox"
                                                v-model="
                                                    setting.is_invoice_footer
                                                " />
                                            <h5>{{ $t("invoice_footer") }}</h5>
                                            <span class="checkmark"></span
                                        ></label>
                                    </b-col>

                                    <b-col
                                        md="6"
                                        sm="6"
                                        class="mt-4 mb-4"
                                        v-if="setting.is_invoice_footer"
                                    >
                                        <validation-provider
                                            name="invoice_footer"
                                            :rules="{ required: true }"
                                            ref="InvoiceFooter"
                                            v-slot="validationContext"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('invoice_footer') +
                                                    ' ' +
                                                    '*'
                                                "
                                            >
                                                <textarea
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="invoice_footer-feedback"
                                                    v-model="
                                                        setting.invoice_footer
                                                    "
                                                    class="form-control"
                                                    :placeholder="
                                                        $t('invoice_footer')
                                                    "
                                                    @input="validationContext.validate"
                                                ></textarea>
                                                <b-form-invalid-feedback
                                                    id="invoice_footer-feedback"
                                                    v-if="(formSubmitted || validationContext.touched) && validationContext.errors[0]"
                                                    >{{
                                                        validationContext
                                                            .errors[0]
                                                    }}</b-form-invalid-feedback
                                                >
                                            </b-form-group>
                                        </validation-provider>
                                    </b-col>

                                    <b-col md="12">
                                        <b-form-group>
                                            <b-button
                                                variant="primary"
                                                type="submit"
                                                >{{ $t("submit") }}</b-button
                                            >
                                        </b-form-group>
                                    </b-col>
                                </b-row>
                            </b-card-body>
                        </b-card>
                    </b-col>
                </b-row>
            </b-form>
        </validation-observer>

        <!-- Set Default Currency Start Here  -->
        <!-- 
    <b-form @submit.prevent="Set_Default_Currency" v-if="!isLoading">
        <b-row class="mt-5">
          <b-col lg="12" md="12" sm="12">
            <b-card no-body :header="$t('Set_Default_Currency')">
              <b-card-body>
                <b-row>

                  <b-col md="12">
                    <b-form-group>
                      <b-button :disabled="setting.is_default_currency_set" variant="primary" @click="Set_Default_Currency()" > {{ setting.is_default_currency_set ? $t('Default_Currency_already_set') : $t('Set_Default_Currency')}}</b-button>
                    </b-form-group>
                  </b-col>
                </b-row>
              </b-card-body>
            </b-card>
          </b-col>
        </b-row>
      </b-form> -->

        <!-- Set Default Currency End Here  -->

        <!-- Clear Cache -->
        <b-form @submit.prevent="Clear_Cache" v-if="!isLoading">
            <b-row class="mt-5">
                <b-col lg="12" md="12" sm="12">
                    <b-card no-body :header="$t('Clear_Cache')">
                        <b-card-body>
                            <b-row>
                                <b-col md="12">
                                    <b-form-group>
                                        <b-button
                                            variant="primary"
                                            @click="Clear_Cache()"
                                            >{{ $t("Clear_Cache") }}</b-button
                                        >
                                    </b-form-group>
                                </b-col>
                            </b-row>
                        </b-card-body>
                    </b-card>
                </b-col>
            </b-row>
        </b-form>

        <!-- Run migrate:fresh (Admin Only) -->
        <b-form @submit.prevent="Run_Migrate_Fresh" v-if="!isLoading && is_admin">
            <b-row class="mt-5">
                <b-col lg="12" md="12" sm="12">
                    <b-card no-body :header="$t('Database_Reset_Admin')">
                        <b-card-body>
                            <b-row>
                                <b-col md="12">
                                    <b-form-group>
                                        <b-button
                                            variant="danger"
                                            :disabled="isMigratingFresh"
                                            @click="Run_Migrate_Fresh()"
                                            >{{
                                                isMigratingFresh
                                                    ? $t("Running")
                                                    : $t("Run_migrate_fresh")
                                            }}</b-button
                                        >
                                    </b-form-group>
                                </b-col>
                            </b-row>
                        </b-card-body>
                    </b-card>
                </b-col>
            </b-row>
        </b-form>

        <!-- expiry date  -->

        <b-form @submit.prevent="ExpiryDate" v-if="!isLoading">
            <b-row class="mt-5">
                <b-col lg="12" md="12" sm="12">
                    <b-card no-body :header="$t('ExpiryDate')">
                        <b-card-body>
                            <b-row>
                                <b-col md="12">
                                    <b-form-group>
                                        <!-- Show Expiry Date  -->
                                        <b-col md="4" class="mt-3 mb-3">
                                            <label
                                                class="switch switch-primary mr-3"
                                            >
                                                {{
                                                    $t("Do_you_use_expiry_date")
                                                }}
                                                <input
                                                    type="checkbox"
                                                    v-model="is_expiryDate_set"
                                                />
                                                <!-- v-model="
                                                      
                                                    " -->
                                                <span class="slider"></span>
                                            </label>
                                        </b-col>

                                        <b-button
                                            variant="primary"
                                            @click="ExpiryDate()"
                                            >{{ $t("submit") }}</b-button
                                        >
                                    </b-form-group>
                                </b-col>
                            </b-row>
                        </b-card-body>
                    </b-card>
                </b-col>
            </b-row>
        </b-form>
    </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";
import NProgress from "nprogress";

export default {
    metaInfo() {
        return {
            title: this.$t("SystemSettings"),
        };
    },
    data() {
        return {
            isLoading: true,
            data: new FormData(),
            settings: [],
            currencies: [],
            clients: [],
            warehouses: [],
            sms_gateway: [],
            zones_array: [],
            is_expiryDate_set: false,
            is_admin: false,
            isMigratingFresh: false,
            formSubmitted: false,
            setting: {
                client_id: "",
                warehouse_id: "",
                currency_id: "",
                email: "",
                logo: "",
                CompanyName: "",
                CompanyPhone: "",
                CompanyAdress: "",
                footer: "",
                developed_by: "",
                default_language: "",
                // is_default_currency_set:false,
                sms_gateway: "",
                is_invoice_footer: "",
                invoice_footer: "",
            },
        };
    },

    methods: {
        ...mapActions(["refreshUserPermissions"]),

        async SetLocal(locale) {
            const selectedLanguage = await this.$store.dispatch("language/setLanguage", locale);
            this.$i18n.locale = selectedLanguage;
            Fire.$emit("ChangeLanguage");
        },

        //------------- Submit Validation Setting
        Submit_Setting() {
            this.formSubmitted = true;
            this.syncSettingValidation();
            this.$refs.form_setting.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        // "danger",
                        // this.$t("Please_fill_the_form_correctly"),
                        // this.$t("Failed")
                    );
                } else {
                    this.Update_Settings();
                }
            });
        },

        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },
        syncSettingValidation() {
            const refs = this.$refs || {};
            const fields = [
                ["Email", this.setting.email],
                ["CompanyName", this.setting.CompanyName],
                ["CompanyPhone", this.setting.CompanyPhone],
                ["DevelopedBy", this.setting.developed_by],
                ["Footer", this.setting.footer],
                ["DefaultLanguage", this.setting.default_language],
                ["Address", this.setting.CompanyAdress],
            ];

            fields.forEach(([refName, value]) => {
                const ref = refs[refName];
                if (ref && typeof ref.validate === "function") {
                    ref.validate(value);
                }
            });

            if (this.setting.is_invoice_footer) {
                const invoiceRef = refs.InvoiceFooter;
                if (invoiceRef && typeof invoiceRef.validate === "function") {
                    invoiceRef.validate(this.setting.invoice_footer);
                }
            }
        },

        //------------------------------ Event Upload Logo -------------------------------\\
        async onFileSelected(value) {
            const files =
                value && value.target && value.target.files
                    ? Array.from(value.target.files)
                    : Array.isArray(value)
                    ? value
                    : value
                    ? [value]
                    : [];
            const eventLike = value && value.target ? value : { target: { files } };
            const { valid } = await this.$refs.Logo.validate(eventLike);

            if (valid && files[0]) {
                this.setting.logo = files[0];
            } else {
                this.setting.logo = "";
            }
        },

        Selected_Time_Zone(value) {
            if (value === null) {
                this.setting.timezone = "";
            }
        },

        //---------------------------------- Update Settings ----------------\\
        Update_Settings() {
            NProgress.start();
            NProgress.set(0.1);
            var self = this;
            self.data.append("client", self.setting.client_id);
            self.data.append("warehouse", self.setting.warehouse_id);
            self.data.append("currency", self.setting.currency_id);
            self.data.append("email", self.setting.email);
            self.data.append("logo", self.setting.logo);
            self.data.append("CompanyName", self.setting.CompanyName);
            self.data.append("CompanyPhone", self.setting.CompanyPhone);
            self.data.append("CompanyAdress", self.setting.CompanyAdress);
            self.data.append("footer", self.setting.footer);
            self.data.append("developed_by", self.setting.developed_by);
            self.data.append("default_language", self.setting.default_language);
            self.data.append("sms_gateway", self.setting.sms_gateway);
            self.data.append(
                "is_invoice_footer",
                self.setting.is_invoice_footer
            );
            self.data.append("invoice_footer", self.setting.invoice_footer);
            self.data.append("timezone", self.setting.timezone);
            self.data.append("_method", "put");

            axios
                .post("settings/" + self.setting.id, self.data)
                .then((response) => {
                    Fire.$emit("Event_Setting");
                    this.makeToast(
                        "success",
                        this.$t("Successfully_Updated"),
                        this.$t("Success")
                    );
                    // this.refreshUserPermissions();
                    NProgress.done();
                    this.SetLocal(self.setting.default_language);
                })
                .catch((error) => {
                    this.makeToast(
                        // "danger",
                        // this.$t("InvalidData"),
                        // this.$t("Failed")
                    );
                    NProgress.done();
                });
        },

        //---------------------------------- Set Default Currency ----------------\\
        Set_Default_Currency() {
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get("set_default_currency")
                .then((response) => {
                    this.makeToast(
                        "success",
                        this.$t("Default_Currency_set_successfully"),
                        this.$t("Success")
                    );
                    this.Get_Settings();
                    NProgress.done();
                })
                .catch((error) => {
                    NProgress.done();
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //---------------------------------- Clear_Cache ----------------\\
        Clear_Cache() {
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get("clear_cache")
                .then((response) => {
                    this.makeToast(
                        "success",
                        this.$t("Cache_cleared_successfully"),
                        this.$t("Success")
                    );
                    NProgress.done();
                })
                .catch((error) => {
                    NProgress.done();
                    this.makeToast(
                        "danger",
                        this.$t("Failed_to_clear_cache"),
                        this.$t("Failed")
                    );
                });
        },

        //---------------------------------- Run migrate:fresh ----------------\\
        async Run_Migrate_Fresh() {
            const result = await this.$swal({
                title: this.$t("Run_migrate_fresh_question"),
                text: this.$t("Run_migrate_fresh_warning"),
                input: "password",
                inputLabel: this.$t("Enter_password_to_confirm"),
                inputPlaceholder: this.$t("password"),
                inputAttributes: {
                    autocomplete: "new-password",
                    name: "migrate_fresh_password_confirm",
                    autocapitalize: "off",
                    autocorrect: "off",
                    spellcheck: "false",
                    "data-lpignore": "true",
                },
                didOpen: (popup) => {
                    const input = popup.querySelector(".swal2-input");
                    if (input) {
                        input.value = "";
                        input.setAttribute("autocomplete", "new-password");
                        input.setAttribute("name", "migrate_fresh_password_confirm");
                    }
                },
                showCancelButton: true,
                confirmButtonText: this.$t("Run"),
                cancelButtonText: this.$t("Cancel"),
                inputValidator: (value) => {
                    if (!value) {
                        return this.$t("Password_is_required");
                    }
                },
            });

            if (!result || !result.value) {
                return;
            }

            this.isMigratingFresh = true;
            NProgress.start();
            NProgress.set(0.1);

            axios
                .post("run_migrate_fresh", {
                    password: result.value,
                })
                .then((response) => {
                    this.makeToast(
                        "success",
                        (response && response.data && response.data.message) ||
                            this.$t("Database_migrated_successfully"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    const message =
                        (error && error.message) ||
                        (error &&
                            error.errors &&
                            error.errors.password &&
                            error.errors.password[0]) ||
                        this.$t("Failed_to_run_migrate_fresh");

                    this.makeToast("danger", message, this.$t("Failed"));
                })
                .finally(() => {
                    this.isMigratingFresh = false;
                    NProgress.done();
                });
        },

        //---------------------------------- ExpiryDate ----------------\\
        ExpiryDate() {
            NProgress.start();
            NProgress.set(0.1);
            
            axios
                .get("Expiry_date", {
                    params: {
                        is_expiry_date: this.is_expiryDate_set,
                    },
                })
                .then((response) => {
                  console.log(response.data);
                    this.makeToast(
                        "success",
                        // this.$t("Expiry_Date"),
                        this.$t("Success")
                        );
                        NProgress.done();
                        this.is_expiryDate_set = response.data.setting.setting.is_expiryDate_set
                })
                .catch((error) => {
                    NProgress.done();
                    // this.makeToast(
                    //     "danger",
                     
                    //     this.$t("Failed")
                    // );
                });
        },

        //---------------------------------- Get SETTINGS ----------------\\
        Get_Settings() {
            axios
                .get("get_Settings_data")
                .then((response) => {
                  this.is_expiryDate_set= response.data.settings.is_expiryDate_set;
                    this.setting = response.data.settings;
                    this.currencies = response.data.currencies;
                    this.clients = response.data.clients;
                    const rawWarehouses = Array.isArray(response.data.warehouses)
                        ? response.data.warehouses
                        : Array.isArray(response.data.Warehouses)
                        ? response.data.Warehouses
                        : [];
                    this.warehouses = rawWarehouses
                        .map((warehouse) => ({
                            id:
                                warehouse && warehouse.id !== undefined
                                    ? warehouse.id
                                    : warehouse &&
                                      warehouse.ID !== undefined
                                    ? warehouse.ID
                                    : warehouse &&
                                      warehouse.Id !== undefined
                                    ? warehouse.Id
                                    : "",
                            name:
                                warehouse && warehouse.name !== undefined
                                    ? String(warehouse.name)
                                    : warehouse &&
                                      warehouse.Name !== undefined
                                    ? String(warehouse.Name)
                                    : warehouse &&
                                      warehouse.warehouse_name !== undefined
                                    ? String(warehouse.warehouse_name)
                                    : "",
                        }))
                        .filter(
                            (warehouse) =>
                                warehouse.id !== null &&
                                warehouse.id !== undefined &&
                                warehouse.id !== "" &&
                                warehouse.name.trim() !== ""
                        );
                    this.sms_gateway = response.data.sms_gateway;
                    this.zones_array = response.data.zones_array;
                    this.is_admin = !!response.data.is_admin;
                    this.isLoading = false;
                    this.formSubmitted = false;
                    this.$nextTick(() => {
                        this.syncSettingValidation();
                        this.$refs.form_setting &&
                            this.$refs.form_setting.reset();
                    });
                })
                .catch((error) => {
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_Settings();

        Fire.$on("Event_Setting", () => {
            this.Get_Settings();
        });
    },
};
</script>

