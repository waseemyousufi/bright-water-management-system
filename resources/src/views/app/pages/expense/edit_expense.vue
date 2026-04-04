<template>
    <div class="main-content">
        <breadcumb :page="$t('Edit_Expense')" :folder="$t('Expenses')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <validation-observer ref="Edit_Expense" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Expense">
                <b-row>
                    <b-col lg="12" md="12" sm="12">
                        <b-card>
                            <b-row>
                                <!-- date  -->
                                <b-col lg="4" md="6" sm="12">
                                    <validation-provider
                                        ref="expenseDateProvider"
                                        name="date"
                                        :rules="{ required: true }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="$t('date') + ' ' + '*'"
                                        >
                                            <b-form-input
                                                :state="
                                                    getValidationState(
                                                        validationContext
                                                    )
                                                "
                                                aria-describedby="date-feedback"
                                                type="date"
                                                v-model="expense.date"
                                                @input="validationContext.validate"
                                            ></b-form-input>
                                            <b-form-invalid-feedback
                                                id="date-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- warehouse -->
                                <b-col lg="4" md="6" sm="12">
                                    <validation-provider
                                        ref="expenseWarehouseProvider"
                                        name="warehouse"
                                        :rules="{ required: true }"
                                     v-slot="validationContext">
                                        <b-form-group
                                            :label="$t('warehouse') + ' ' + '*'"
                                        >
                                            <v-select
                                                :class="{
                                                    'is-invalid':
                                                        !!validationContext.errors.length,
                                                }"
                                                :state="
                                                    validationContext.errors[0]
                                                        ? false
                                                        : validationContext.valid
                                                        ? true
                                                        : null
                                                "
                                                v-model="expense.warehouse_id"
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
                                                @input="validationContext.validate"
                                            />
                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Expense_Category  -->
                                <b-col lg="4" md="6" sm="12">
                                    <validation-provider
                                        ref="expenseCategoryProvider"
                                        name="category"
                                        :rules="{ required: true }"
                                     v-slot="validationContext">
                                        <b-form-group
                                            :label="
                                                $t('Expense_Category') +
                                                ' ' +
                                                '*'
                                            "
                                        >
                                            <v-select
                                                :class="{
                                                    'is-invalid':
                                                        !!validationContext.errors.length,
                                                }"
                                                :state="
                                                    validationContext.errors[0]
                                                        ? false
                                                        : validationContext.valid
                                                        ? true
                                                        : null
                                                "
                                                v-model="expense.category_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Category')
                                                "
                                                :options="
                                                    expense_Category.map(
                                                        (expense_Category) => ({
                                                            label: expense_Category.name,
                                                            value: expense_Category.id,
                                                        })
                                                    )
                                                "
                                                @input="validationContext.validate"
                                            />
                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Amount  -->
                                <b-col lg="3" md="3" sm="12">
                                    <validation-provider
                                        ref="expenseAmountProvider"
                                        name="Amount"
                                        :rules="{
                                            required: true,
                                            regex: /^\d*\.?\d*$/,
                                        }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="$t('Amount') + ' ' + '*'"
                                        >
                                        <b-input-group :append="currency">
                                            <b-form-input
                                                :state="
                                                    getValidationState(
                                                        validationContext
                                                    )
                                                "
                                                aria-describedby="Amount-feedback"
                                                label="Amount"
                                                :placeholder="$t('Amount')"
                                                v-model="expense.amount"
                                                @input="validationContext.validate"
                                            ></b-form-input>
                                            </b-input-group>
                                            <b-form-invalid-feedback
                                                id="Amount-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >

                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- money account -->

                                <b-col lg="3" md="3" sm="12">
                                    <validation-provider
                                        ref="expenseMoneyAccountProvider"
                                        name="MoneyAccount"
                                        :rules="{ required: true }"
                                     v-slot="validationContext">
                                        <b-form-group
                                            :label="
                                                $t('MoneyAccount') + ' ' + '*'
                                            "
                                        >
                                            <!-- :reduce="label => label.value" -->
                                            <v-select
                                                :class="{
                                                    'is-invalid':
                                                        !!validationContext.errors.length,
                                                }"
                                                :state="
                                                    validationContext.errors[0]
                                                        ? false
                                                        : validationContext.valid
                                                        ? true
                                                        : null
                                                "
                                                v-model="expense.money_account_id"
                                                :reduce="
                                                    (account) => account.value
                                                "
                                                :placeholder="
                                                    $t('Choose_Currency')
                                                "
                                                :disabled="editmode"
                                                :options="
                                                    moneyAccounts.map(
                                                        (account) => ({
                                                            label: account.name,
                                                            value: account.id,
                                                            account:
                                                                account.currency,
                                                        })
                                                    )
                                                "
                                                @input="(val) => { handleChangeCurrency(val); validationContext.validate(val); }"
                                            ></v-select>
                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Details -->
                                <b-col lg="6" md="6" sm="12">
                                    <validation-provider
                                        name="Details"
                                        :rules="{ required: false }"
                                     v-slot="{ valid, errors }">
                                        <b-form-group
                                            :label="$t('Details') "
                                        >
                                            <textarea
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
                                                v-model="expense.details"
                                                rows="4"
                                                class="form-control"
                                                :placeholder="$t('Afewwords')"
                                            ></textarea>
                                            <b-form-invalid-feedback>{{
                                                errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <b-col md="12">
                                    <b-form-group>
                                        <b-button
                                            variant="primary"
                                            type="submit"
                                            :disabled="SubmitProcessing"
                                            >{{ $t("submit") }}</b-button
                                        >
                                        <div
                                            v-once
                                            class="typo__p"
                                            v-if="SubmitProcessing"
                                        >
                                            <div
                                                class="spinner sm spinner-primary mt-3"
                                            ></div>
                                        </div>
                                    </b-form-group>
                                </b-col>
                            </b-row>
                        </b-card>
                    </b-col>
                </b-row>
            </b-form>
        </validation-observer>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Edit Expense",
    },
    data() {
        return {
            isLoading: true,
            SubmitProcessing: false,
            warehouses: [],
            currencies: [],
            moneyAccounts: [],
            currency:"",
            account: [],
            editmode: false,
            // money_account_id:"",
            expense_Category: [],
            expense: {
                date: "",
                warehouse_id: "",
                category_id: "",
                details: "",
                amount: "",
            },
        };
    },

    methods: {

        normalizeDate(value) {
            if (!value) {
                return "";
            }
            if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
                return value;
            }
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(value)) {
                const parts = value.split("/");
                return `${parts[2]}-${parts[0]}-${parts[1]}`;
            }
            return "";
        },

        syncValidationState() {
            if (this.$refs.Edit_Expense) {
                this.$refs.Edit_Expense.reset();
            }
            if (this.$refs.expenseDateProvider) {
                this.$refs.expenseDateProvider.validate(this.expense.date);
            }
            if (this.$refs.expenseWarehouseProvider) {
                this.$refs.expenseWarehouseProvider.validate(
                    this.expense.warehouse_id
                );
            }
            if (this.$refs.expenseCategoryProvider) {
                this.$refs.expenseCategoryProvider.validate(
                    this.expense.category_id
                );
            }
            if (this.$refs.expenseAmountProvider) {
                this.$refs.expenseAmountProvider.validate(this.expense.amount);
            }
            if (this.$refs.expenseMoneyAccountProvider) {
                this.$refs.expenseMoneyAccountProvider.validate(
                    this.expense.money_account_id
                );
            }
        },

        handleChangeCurrency(index) {
            let singleMoneyAccount = this.moneyAccounts.filter(
                (money) => String(money.id) === String(index)
            );
            this.account = singleMoneyAccount;

            this.currency = singleMoneyAccount.length
                ? singleMoneyAccount[0].currency
                : "";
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

        //------------- Submit Validation Update Expense
        Submit_Expense() {
            this.expense.warehouse_id = this.normalizeSelectValue(this.expense.warehouse_id);
            this.expense.category_id = this.normalizeSelectValue(this.expense.category_id);
            this.expense.money_account_id = this.normalizeSelectValue(this.expense.money_account_id);

            const amount = Number(this.expense.amount);
            if (
                !this.expense.date ||
                !this.expense.warehouse_id ||
                !this.expense.category_id ||
                !this.expense.money_account_id ||
                this.expense.amount === "" ||
                Number.isNaN(amount)
            ) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (this.$refs.Edit_Expense && typeof this.$refs.Edit_Expense.reset === "function") {
                this.$refs.Edit_Expense.reset();
            }
            this.Update_Expense();
        },

        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        //------ Validation State
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //--------------------------------- Update Expense -------------------------\\
        Update_Expense() {
            this.SubmitProcessing = true;
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            let id = this.$route.params.id;
            axios
                .put(`expenses/${id}`, {
                    expense: this.expense,
                    account: this.account
                })
                .then((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.makeToast(
                        "success",
                        this.$t("Successfully_Updated"),
                        this.$t("Success")
                    );
                    this.SubmitProcessing = false;
                    this.$router.push({ name: "index_expense" });
                })
                .catch((error) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                    this.SubmitProcessing = false;
                });
        },

        //---------------------------------------Get Expense Elements ------------------------------\\
        GetElements() {
            let id = this.$route.params.id;
            axios
                .get(`expenses/${id}/edit`)
                .then((response) => {
                    this.moneyAccounts = response.data.money_accounts;
                    this.currencies = response.data.currencies;
                    this.expense = {
                        ...response.data.expense,
                        date: this.normalizeDate(response.data.expense.date),
                    };
                    this.expense_Category = response.data.expense_Category;
                    this.warehouses = response.data.warehouses;
                    this.isLoading = false;
                    this.handleChangeCurrency(this.expense.money_account_id);
                    if (!this.currency) {
                        this.currency = response.data.currency;
                    }
                    this.$nextTick(() => {
                        this.syncValidationState();
                    });
                })
                .catch((response) => {
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },
    },

    //----------------------------- Created function-------------------
    created() {
        this.GetElements();
    },
};
</script>

