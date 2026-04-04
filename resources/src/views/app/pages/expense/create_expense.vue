<template>
    <div class="main-content">
        <breadcumb :page="$t('Create_Expense')" :folder="$t('Expenses')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <validation-observer ref="Create_Expense" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Expense">
                <b-row>
                    <b-col lg="12" md="12" sm="12">
                        <b-card>
                            <b-row>
                                <!-- date  -->
                                <b-col lg="4" md="6" sm="12">
                                    <validation-provider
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
                                                @input="validationContext.validate"
                                                :options="
                                                    warehouses.map(
                                                        (warehouses) => ({
                                                            label: warehouses.name,
                                                            value: warehouses.id,
                                                        })
                                                    )
                                                "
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
                                                @input="validationContext.validate"
                                                :options="
                                                    expense_Category.map(
                                                        (expense_Category) => ({
                                                            label: expense_Category.name,
                                                            value: expense_Category.id,
                                                        })
                                                    )
                                                "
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
                                            <!-- <b-input-group-append
                                                style="
                                                    position: absolute;
                                                    right: 0;
                                                    top: 0;
                                                "
                                            > -->
                                            <!-- <b-button variant="primary">
                                                    <span>
                                                        {{ currency }}
                                                    </span>
                                                </b-button> -->
                                            <!-- </b-input-group-append> -->
                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- money account -->

                                <b-col lg="3" md="3" sm="12">
                                    <validation-provider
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
                                                v-model="account_id"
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
                                            <b-form-invalid-feedback
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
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
                                            :label="$t('Details')"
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
        title: "Create Expense",
    },
    data() {
        return {
            isLoading: true,
            SubmitProcessing: false,
            currency: "",
            warehouses: [],

            currencies: [],
            moneyAccounts: [],
            account_id: "",

            account: {
                id: "",
                name: "",
                amount: "",
                // currency: 1,
                // currency_id: "",
            },
            expense_Category: [],
            expense: {
                date: new Date().toISOString().slice(0, 10),
                warehouse_id: "",
                category_id: "",
                details: "",
                amount: "",
            },
        };
    },

    methods: {
        normalizeLookupList(payload, candidateKeys = []) {
            const unwrap = (value) => {
                if (Array.isArray(value)) {
                    return value;
                }

                if (!value || typeof value !== "object") {
                    return null;
                }

                if (Array.isArray(value.data)) {
                    return value.data;
                }

                if (Array.isArray(value.items)) {
                    return value.items;
                }

                if (Array.isArray(value.results)) {
                    return value.results;
                }

                if (Array.isArray(value.rows)) {
                    return value.rows;
                }

                return null;
            };

            const direct = unwrap(payload);
            if (direct) {
                return direct;
            }

            if (!payload || typeof payload !== "object") {
                return [];
            }

            for (const key of candidateKeys) {
                const found = unwrap(payload[key]);
                if (found) {
                    return found;
                }
            }

            if (payload.data && typeof payload.data === "object") {
                const nestedDirect = unwrap(payload.data);
                if (nestedDirect) {
                    return nestedDirect;
                }

                for (const key of candidateKeys) {
                    const found = unwrap(payload.data[key]);
                    if (found) {
                        return found;
                    }
                }
            }

            return [];
        },

        normalizeMoneyAccountOptions(accounts) {
            return accounts
                .map((account) => {
                    const attributes =
                        account && account.attributes && typeof account.attributes === "object"
                            ? account.attributes
                            : {};
                    const accountId =
                        account && account.id !== undefined
                            ? account.id
                            : account && account.ID !== undefined
                            ? account.ID
                            : account && account.Id !== undefined
                            ? account.Id
                            : attributes.id !== undefined
                            ? attributes.id
                            : "";
                    const accountName =
                        account && account.name !== undefined
                            ? account.name
                            : account && account.Name !== undefined
                            ? account.Name
                            : account && account.account_name !== undefined
                            ? account.account_name
                            : attributes.name !== undefined
                            ? attributes.name
                            : "";
                    const accountCurrency =
                        account && account.currency !== undefined
                            ? account.currency
                            : account && account.code !== undefined
                            ? account.code
                            : account && account.currency_code !== undefined
                            ? account.currency_code
                            : attributes.currency !== undefined
                            ? attributes.currency
                            : attributes.code !== undefined
                            ? attributes.code
                            : "";
                    const accountCurrencyId =
                        account && account.currency_id !== undefined
                            ? account.currency_id
                            : account && account.currencyId !== undefined
                            ? account.currencyId
                            : account && account.CurrencyId !== undefined
                            ? account.CurrencyId
                            : attributes.currency_id !== undefined
                            ? attributes.currency_id
                            : attributes.currencyId !== undefined
                            ? attributes.currencyId
                            : "";

                    return {
                        ...account,
                        id: accountId,
                        name: String(accountName),
                        currency: String(accountCurrency),
                        currency_id: accountCurrencyId,
                    };
                })
                .filter(
                    (account) =>
                        !this.isEmptyValue(account.id) &&
                        !this.isEmptyValue(account.name)
                );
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

        isEmptyValue(value) {
            if (value === null || value === undefined) {
                return true;
            }

            if (typeof value === "string" && value.trim() === "") {
                return true;
            }

            if (Array.isArray(value) && value.length === 0) {
                return true;
            }

            return false;
        },

        normalizeExpenseFormValues() {
            this.expense.date = this.normalizeDate(this.expense.date);
            this.expense.warehouse_id = this.normalizeSelectValue(
                this.expense.warehouse_id
            );
            this.expense.category_id = this.normalizeSelectValue(
                this.expense.category_id
            );
            this.account_id = this.normalizeSelectValue(this.account_id);
            this.expense.amount = this.isEmptyValue(this.expense.amount)
                ? ""
                : String(this.expense.amount);
        },

        handleChangeCurrency(index) {
            const selectedId = this.normalizeSelectValue(index);
            const selectedAccount = this.moneyAccounts.find(
                (money) => String(money.id) === String(selectedId)
            );

            if (!selectedAccount) {
                this.account = [];
                this.account_id = "";
                this.currency = "";
                return;
            }

            this.account = [selectedAccount];
            this.account_id = selectedAccount.id;
            this.currency = selectedAccount.currency || "";
        },
        //------------- Submit Validation Create Expense
        Submit_Expense() {
            this.normalizeExpenseFormValues();
            this.handleChangeCurrency(this.account_id);

            if (
                this.$refs.Create_Expense &&
                typeof this.$refs.Create_Expense.reset === "function"
            ) {
                this.$refs.Create_Expense.reset();
            }

            if (
                this.isEmptyValue(this.expense.date) ||
                this.isEmptyValue(this.expense.warehouse_id) ||
                this.isEmptyValue(this.expense.category_id) ||
                this.isEmptyValue(this.expense.amount) ||
                Number.isNaN(Number(this.expense.amount)) ||
                this.isEmptyValue(this.account_id) ||
                !Array.isArray(this.account) ||
                this.account.length === 0
            ) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            this.Create_Expense();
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

        // ---------------------------Create Expense
        Create_Expense() {
            this.SubmitProcessing = true;
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .post("expenses", {
                    expense: this.expense,
                    account: this.account,
                })
                .then((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.SubmitProcessing = false;
                    this.$router.push({
                        name: "index_expense",
                    });
                    this.makeToast(
                        "success",
                        this.$t("Successfully_Created"),
                        this.$t("Success")
                    );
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
            axios
                .get("expenses/create")
                .then((response) => {
                    const data =
                        response && response.data ? response.data : {};
                    const rawWarehouses = Array.isArray(data.warehouses)
                        ? data.warehouses
                        : Array.isArray(data.Warehouses)
                        ? data.Warehouses
                        : Array.isArray(data.warehouse)
                        ? data.warehouse
                        : Array.isArray(data.Warehouse)
                        ? data.Warehouse
                        : [];
                    const warehouses = rawWarehouses
                        .map((warehouse) => {
                            const warehouseId =
                                warehouse && warehouse.id !== undefined
                                    ? warehouse.id
                                    : warehouse && warehouse.ID !== undefined
                                    ? warehouse.ID
                                    : warehouse && warehouse.Id !== undefined
                                    ? warehouse.Id
                                    : "";
                            const warehouseName =
                                warehouse && warehouse.name !== undefined
                                    ? warehouse.name
                                    : warehouse &&
                                      warehouse.Name !== undefined
                                    ? warehouse.Name
                                    : warehouse &&
                                      warehouse.warehouse_name !== undefined
                                    ? warehouse.warehouse_name
                                    : "";

                            return {
                                id: warehouseId,
                                name: String(warehouseName),
                            };
                        })
                        .filter(
                            (warehouse) =>
                                !this.isEmptyValue(warehouse.id) &&
                                !this.isEmptyValue(warehouse.name)
                        );

                    this.currency =
                        data.currency !== undefined && data.currency !== null
                            ? data.currency
                            : "";
                    const rawMoneyAccounts = this.normalizeLookupList(data, [
                        "money_accounts",
                        "moneyAccounts",
                        "MoneyAccounts",
                        "Money_Accounts",
                        "accounts",
                        "Accounts",
                    ]);
                    this.moneyAccounts =
                        this.normalizeMoneyAccountOptions(rawMoneyAccounts);
                    this.currencies = Array.isArray(data.currencies)
                        ? data.currencies
                        : [];
                    this.expense_Category = Array.isArray(
                        data.Expenses_category
                    )
                        ? data.Expenses_category
                        : Array.isArray(data.expenses_category)
                        ? data.expenses_category
                        : [];
                    this.warehouses = warehouses;
                    this.isLoading = false;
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

