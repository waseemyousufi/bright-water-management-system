<template>
    <div class="main-content">
        <breadcumb :page="$t('MoneyAccount')" :folder="$t('Settings')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>
        <b-card class="wrapper" v-if="!isLoading">
            <vue-good-table
                mode="remote"
                :columns="columns"
                :search-options="{
                    enabled: true,
                    placeholder: 'search table',
                }"
                :totalRows="totalRows"
                :rows="processedData"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
                :select-options="{
                    enabled: true,
                    clearSelectionText: '',
                }"
                @on-selected-rows-change="selectionChanged"
                :pagination-options="{
                    enabled: true,
                    mode: 'records',
                    nextLabel: 'next',
                    prevLabel: 'prev',
                }"
                styleClass="table-hover tableOne vgt-table"
            >
                <!-- <div slot="selected-row-actions">
                    <button
                        class="btn btn-danger btn-sm"
                        @click="delete_by_selected()"
                    >
                        {{ $t("Del") }}
                    </button>
                </div> -->
                <template v-slot:table-actions>
                <div class="mt-2 mb-3">
                    <b-button
                        @click="New_Exchange()"
                        type="button"
                        class="btn-sm btn btn-primary btn-icon m-1"
                    >
                        <span class="ul-btn__icon">
                            <i class="i-Add"></i>
                        </span>
                        <span class="ul-btn__text ml-1">{{ $t("MoneyTransfer") }}</span>
                    </b-button>

                    <b-button
                        @click="New_MoneyAccount()"
                        type="button"
                        class="btn-sm btn btn-primary btn-icon m-1"
                    >
                        <span class="ul-btn__icon">
                            <i class="i-Add"></i>
                        </span>
                        <span class="ul-btn__text ml-1">{{ $t("Add") }}</span>
                    </b-button>
                </div>
                </template>

                <template v-slot:table-row="props">
                    <span v-if="props.column.field == 'actions'">
                        <b-button
                            type="button"
                            variant="link"
                            class="p-0"
                            :title="$t('View')"
                            v-b-tooltip.hover
                            @click.stop="goToMoneyAccountDetail(props.row.id)"
                        >
                            <i class="i-Eye text-25 text-info"></i>
                        </b-button>
                        <a
                            @click="Edit_MoneyAccount(props.row)"
                            title="Edit"
                            v-b-tooltip.hover
                        >
                            <i class="i-Edit text-25 text-success"></i>
                        </a>
                        <!-- <a
                        
                            title="Delete"
                            v-b-tooltip.hover
                            @click="Remove_MoneyAccount(props.row.id)"
                        >
                            <i class="i-Close-Window text-25 text-danger"></i>
                        </a> -->
                    </span>
                </template>
            </vue-good-table>
        </b-card>
        <validation-observer ref="create_account">
            <b-modal
                hide-footer
                size="lg"
                id="New_MoneyAccount"
                :title="editmode ? $t('Edit') : $t('Add')"
            >
                <b-form @submit.prevent="Submit_MoneyAccount">
                    <b-row>
                        <!--  MoneyAccount  name-->
                        <b-col md="12">
                            <validation-provider
                                ref="accountNameProvider"
                                name="account name"
                                :rules="{ required: true, min: 3 }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('AccountName') + ' ' + '*'"
                                >
                                    <b-form-input
                                        :placeholder="
                                            $t('Enter_MoneyAccount_name')
                                        "
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="Name-feedback"
                                        label="Name"
                                        v-model="account.name"
                                        @input="validationContext.validate"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="Name-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- account -->
                        <b-col md="6" v-show="!isEditing">
                            <!-- <b-col md="6"> -->
                            <validation-provider
                                ref="amountProvider"
                                name="Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <!-- currencies[account.currency ?? 0].code -->
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group
                                        :append="
                                            currencies[currentCurrencyIndex]
                                                ? currencies[
                                                      currentCurrencyIndex
                                                  ].code
                                                : ''
                                        "
                                    >
                                        <b-form-input
                                            :placeholder="$t('Enter_Amount')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            :disabled="editmode"
                                            aria-describedby="amount-feedback"
                                            label="Amount"
                                            v-model="account.amount"
                                            @input="validationContext.validate"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="amount-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- v-model="" -->
                        <!-- class="mr-2" -->
                        <b-col md="6">
                            <validation-provider
                                ref="currencyProvider"
                                name="Currency"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('currency') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                        :placeholder="$t('Choose_Currency')"
                                        v-model="account.currency_id"
                                        :disabled="editmode"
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
                                        :options="
                                            currencies.map((currency) => ({
                                                label: currency.name,
                                                value: currency.id,
                                            }))
                                        "
                                        :reduce="(currency) => currency.value"
                                        @input="(val) => { handleChangeCurrency(val); validationContext.validate(val); }"
                                        aria-describedby="currency-feedback"
                                    ></v-select>
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="SubmitProcessing"
                                >{{ $t("submit") }}</b-button
                            >
                            <div v-once class="typo__p" v-if="SubmitProcessing">
                                <div
                                    class="spinner sm spinner-primary mt-3"
                                ></div>
                            </div>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>

        <!-- exchange start here -->

        <validation-observer ref="Create_Exchange">
            <b-modal
                hide-footer
                size="lg"
                id="New_Exchange"
                :title="$t('MoneyTransfer')"
            >
                <b-form @submit.prevent="Submit_Exchange">
                    <b-row>
                        <b-col md="6">
                            <validation-provider
                                name="From_Money_Account"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('MoneyAccount') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                        :placeholder="$t('Choose_MoneyAccount')"
                                        v-model="fromAccount.id"
                                        :options="
                                            moneyAccounts.map((account) => ({
                                                label: account.name,
                                                value: account.id,
                                                currency: account.currency, // Include currency property
                                            }))
                                        "
                                        :reduce="(account) => account.value"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="currency-feedback"
                                        @input="(val) => { handleChangefromAccount(val); validationContext.validate(val); }"
                                    ></v-select>

                                    <!-- @input="handleChangeCurrency" -->
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>
                        <b-col md="6">
                            <validation-provider
                                name="To_Money_Account"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('MoneyAccount') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                        :placeholder="$t('Choose_MoneyAccount')"
                                        v-model="accountTwo.id"
                                        :options="
                                            moneyAccounts.map((account) => ({
                                                label: account.name,
                                                value: account.id,
                                                currency: account.currency, // Include currency property
                                            }))
                                        "
                                        :reduce="(account) => account.value"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="currency-feedback"
                                        @input="(val) => { handleChangeAccountTwo(val); validationContext.validate(val); }"
                                    ></v-select>
                                        
                                    <!-- @input="handleChangeCurrency" -->
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>
                        <!-- v-model="" -->
                        <!-- class="mr-2" -->
                        <!-- account -->
                        <b-col md="6">
                            <!-- <b-col md="6"> -->
                            <validation-provider
                                name="From_Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <!-- currencies[account.currency ?? 0].code -->
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group
                                        :append="fromAccount.currency === '' ?  'USD' :  fromAccount.currency"
                                    >
                                        <b-form-input
                                            :placeholder="$t('Enter_Amount')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="amount-feedback"
                                            label="Amount"
                                            v-model="fromAccount.amount"
                                            @input="validationContext.validate"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="Rate-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
                            <!-- <b-col md="6"> -->
                            <validation-provider
                                name="To_Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <!-- currencies[account.currency ?? 0].code -->
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group
                                        :append="accountTwo.currency === '' ?  'USD' :  accountTwo.currency"
                                    >
                                        <b-form-input
                                            :placeholder="$t('Enter_Amount')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="amount-feedback"
                                            label="Amount"
                                            v-model="accountTwo.amount"
                                            @input="validationContext.validate"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="Rate-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="SubmitProcessing"
                                >{{ $t("submit") }}</b-button
                            >
                            <div v-once class="typo__p" v-if="SubmitProcessing">
                                <div
                                    class="spinner sm spinner-primary mt-3"
                                ></div>
                            </div>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>

        <!-- exchange end here -->
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Currency",
    },
    data() {
        return {
            isLoading: true,
            SubmitProcessing: false,
            serverParams: {
                columnFilters: {},
                sort: {
                    field: "id",
                    type: "desc",
                },
                page: 1,
                perPage: 10,
            },
            selectedIds: [],
            totalRows: "",

            currencies: [],
            search: "",
            limit: "10",
            moneyAccounts: [],
            editmode: false,
            currentCurrencyIndex: 0,

            account: {
                id: "",
                name: "",
                amount: "",
                currency_id: "",
            },

            fromAccount: {
                id: "",
                amount: "",
                currency: "",
            },
            accountTwo: {
                id: "",
                amount: "",
                currency: "",
            },
        };
    },
    computed: {
        processedData() {
            // (${row.currency})
            return this.moneyAccounts.map((row) => ({
                ...row,
                nameWithCurrency: `${row.name}  `,
                amountWithCurrency: `${row.amount}  (${row.currency})`,
            }));
        },
        columns() {
            return [
                {
                    label: this.$t("AccountName"),
                    field: "nameWithCurrency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Amount"),
                    field: "amountWithCurrency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("currency"),
                    field: "currency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Action"),
                    field: "actions",
                    html: true,
                    tdClass: "text-right",
                    thClass: "text-right",
                    sortable: false,
                },
            ];
        },
    },

    methods: {
        goToMoneyAccountDetail(id) {
            this.$router.push({
                name: "moneyAccountDetail",
                params: { id },
            });
        },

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

        normalizeMoneyAccountOptions(accounts) {
            return accounts
                .map((account) => {
                    const attributes =
                        account &&
                        account.attributes &&
                        typeof account.attributes === "object"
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
                    const accountAmount =
                        account && account.amount !== undefined
                            ? account.amount
                            : attributes.amount !== undefined
                            ? attributes.amount
                            : "";
                    const accountCurrencyId =
                        account && account.currency_id !== undefined
                            ? account.currency_id
                            : account && account.currencyId !== undefined
                            ? account.currencyId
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
                        amount: accountAmount,
                        currency_id: accountCurrencyId,
                    };
                })
                .filter(
                    (account) =>
                        account.id !== "" && account.name.trim() !== ""
                );
        },

        normalizeCurrencyOptions(currencies) {
            return currencies
                .map((currency) => {
                    const attributes =
                        currency &&
                        currency.attributes &&
                        typeof currency.attributes === "object"
                            ? currency.attributes
                            : {};

                    return {
                        ...currency,
                        id:
                            currency && currency.id !== undefined
                                ? currency.id
                                : attributes.id !== undefined
                                ? attributes.id
                                : "",
                        name:
                            currency && currency.name !== undefined
                                ? currency.name
                                : attributes.name !== undefined
                                ? attributes.name
                                : "",
                        code:
                            currency && currency.code !== undefined
                                ? currency.code
                                : attributes.code !== undefined
                                ? attributes.code
                                : "",
                    };
                })
                .filter((currency) => currency.id !== "");
        },

        handleChangeCurrency(value) {
            const currencyId = this.normalizeSelectValue(
                value !== undefined ? value : this.account.currency_id
            );
            const index = this.currencies.findIndex(
                (currency) => String(currency.id) === String(currencyId)
            );
            this.currentCurrencyIndex = index >= 0 ? index : 0;
        },
        handleChangefromAccount(account) {
            const moneyAccountId = this.normalizeSelectValue(account);
            const selectedAccount = this.moneyAccounts.find(
                (item) => String(item.id) === String(moneyAccountId)
            );
            this.fromAccount.currency = selectedAccount
                ? selectedAccount.currency || ""
                : "";
        },

        handleChangeAccountTwo(account) {
            const moneyAccountId = this.normalizeSelectValue(account);
            const selectedAccount = this.moneyAccounts.find(
                (item) => String(item.id) === String(moneyAccountId)
            );
            this.accountTwo.currency = selectedAccount
                ? selectedAccount.currency || ""
                : "";
        },
        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_MoneyAccount(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_MoneyAccount(1);
            }
        },

        //---- Event Select Rows
        selectionChanged({ selectedRows }) {
            this.selectedIds = [];
            selectedRows.forEach((row, index) => {
                this.selectedIds.push(row.id);
            });
        },

        //---- Event on SortChange
        onSortChange(params) {
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: params[0].field,
                },
            });
            this.Get_MoneyAccount(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_MoneyAccount(this.serverParams.page);
        },

        //---- Validation State Form
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------------- Submit Validation Create & Edit Currency
        Submit_MoneyAccount() {
            this.$refs.create_account.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    if (!this.editmode) {
                        this.Create_moneyAccount();
                    } else {
                        this.Update_MoneyAccount();
                    }
                }
            });
        },

        Submit_Exchange(){
            this.$refs.Create_Exchange.validate().then((success)=>{
                if(!success) {
                    this.makeToast(
                        'danger',
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")

                    )
                }
                else{
                    this.SubmitProcessing = true;


                    axios
                .post("money_accounts/exchange", {
                    fromAccount: this.fromAccount,
                    toAccount: this.accountTwo,
                    
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_MoneyExchange");

                    this.makeToast(
                        "success",
                        this.$t("Create.TitleMoneyAccount"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;

                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });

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

        //------------------------------ Modal (create Currency) -------------------------------\\
        New_MoneyAccount() {
            this.reset_Form();
            this.editmode = false;
            this.$bvModal.show("New_MoneyAccount");
            this.$nextTick(() => {
                this.$refs.create_account && this.$refs.create_account.reset();
            });
        },

        // ----------------------------- Modal (Create Exchanges) -----------------------------\\
        New_Exchange() {
            this.fromAccount = {
                id: "",
                amount: "",
                currency: "",
            };
            this.accountTwo = {
                id: "",
                amount: "",
                currency: "",
            };
            this.$bvModal.show("New_Exchange");
            this.$nextTick(() => {
                this.$refs.Create_Exchange && this.$refs.Create_Exchange.reset();
            });
        },

        //------------------------------ Modal (Update Currency) -------------------------------\\
        Edit_MoneyAccount(account) {
            // console.log(account);
            // this.Get_MoneyAccount(this.serverParams.page);
            this.reset_Form();
            const resolvedCurrency =
                account && account.currency ? String(account.currency) : "";
            const cleanedName = this.sanitizeMoneyAccountName(
                account && account.name ? account.name : "",
                resolvedCurrency
            );
            this.account = {
                id: account.id || "",
                name: cleanedName,
                amount: account.amount || "",
                currency_id: account.currency_id || "",
            };
            this.editmode = true;
            this.handleChangeCurrency(this.account.currency_id);
            console.log(this.moneyAccounts);

            this.$bvModal.show("New_MoneyAccount");
            this.$nextTick(() => {
                this.$refs.create_account && this.$refs.create_account.reset();
                this.$refs.accountNameProvider &&
                    this.$refs.accountNameProvider.validate(this.account.name);
                this.$refs.amountProvider &&
                    this.$refs.amountProvider.validate(this.account.amount);
                this.$refs.currencyProvider &&
                    this.$refs.currencyProvider.validate(
                        this.account.currency_id
                    );
            });
        },

        //--------------------------Get ALL moneyAccounts ---------------------------\\

        Get_MoneyAccount(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    // "money_accounts")
                    "money_accounts?page=" +
                        page +
                        "&SortField=" +
                        this.serverParams.sort.field +
                        "&SortType=" +
                        this.serverParams.sort.type +
                        "&search=" +
                        this.search +
                        "&limit=" +
                        this.limit
                )
                .then((response) => {
                    const data = response && response.data ? response.data : {};
                    const moneyAccounts = this.normalizeLookupList(data, [
                        "money_accounts",
                        "moneyAccounts",
                        "MoneyAccounts",
                        "accounts",
                        "Accounts",
                    ]);
                    const currencies = this.normalizeLookupList(data, [
                        "currencies",
                        "Currencies",
                        "currency",
                        "Currency",
                    ]);

                    this.moneyAccounts =
                        this.normalizeMoneyAccountOptions(moneyAccounts);
                    this.currencies = this.normalizeCurrencyOptions(currencies);
                    this.totalRows =
                        data && data.totalRows !== undefined
                            ? data.totalRows
                            : this.moneyAccounts.length;
                    this.currentCurrencyIndex = 0;

                    // console.log(this.moneyAccounts);
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.isLoading = false;
                })
                .catch((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },

        //----------------------------------Create new currency ----------------\\
        Create_moneyAccount() {
            this.SubmitProcessing = true;
            const currencyCode = this.getCurrencyCodeById(
                this.account.currency_id
            );
            const cleanedName = this.sanitizeMoneyAccountName(
                this.account.name,
                currencyCode
            );
            axios
                .post("money_accounts", {
                    name: cleanedName,
                    amount: this.account.amount,
                    currency_id: this.account.currency_id,
                    updateMode: this.editmode,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_MoneyAccount");


                    this.makeToast(
                        "success",
                        this.$t("Create.TitleMoneyAccount"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;

                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //---------------------------------- Update Currency ----------------\\
        Update_MoneyAccount() {
            this.SubmitProcessing = true;
            // console.log();
            const currencyCode = this.getCurrencyCodeById(
                this.account.currency_id
            );
            const cleanedName = this.sanitizeMoneyAccountName(
                this.account.name,
                currencyCode
            );
            axios
                .put("money_accounts/" + this.account.id, {
                    name: cleanedName,
                    amount: this.account.amount,
                    currency_id: this.account.currency_id,
                    updateMode: this.editmode,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_MoneyAccount");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleMoneyAccount"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //--------------------------- reset Form ----------------\\

        reset_Form() {
            this.account = {
                id: "",
                name: "",
                amount: "",
                currency_id: "",
            };
        },

        getCurrencyCodeById(currencyId) {
            if (!currencyId || !Array.isArray(this.currencies)) {
                return "";
            }
            const found = this.currencies.find(
                (currency) => String(currency.id) === String(currencyId)
            );
            if (!found) {
                return "";
            }
            return found.code || found.currency || "";
        },

        sanitizeMoneyAccountName(name, currencyCode) {
            let result = String(name || "");
            const code = String(currencyCode || "").trim();
            if (!code) {
                return result.trim();
            }
            const escaped = code.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
            const suffix = new RegExp(`\\s*\\(${escaped}\\)\\s*$`);
            while (suffix.test(result)) {
                result = result.replace(suffix, "");
            }
            return result.trim();
        },

        //--------------------------- Remove Money Account----------------\\
        Remove_MoneyAccount(id) {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    axios
                        .delete("money_accounts/" + id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleMoneyAccount"),
                                "success"
                            );

                            Fire.$emit("Delete_MoneyAccount");
                        })
                        .catch(() => {
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },

        //---- Delete currency by selection

        delete_by_selected() {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    // Start the progress bar.
                    NProgress.start();
                    NProgress.set(0.1);
                    axios
                        .post("money_accounts/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleMoneyAccount"),
                                "success"
                            );

                            Fire.$emit("Delete_MoneyAccount");
                        })
                        .catch(() => {
                            // Complete the animation of theprogress bar.
                            setTimeout(() => NProgress.done(), 500);
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_MoneyAccount(1);

        Fire.$on("Event_MoneyAccount", () => {
            setTimeout(() => {
                this.Get_MoneyAccount(this.serverParams.page);
                this.$bvModal.hide("New_MoneyAccount");
            }, 500);
        });

        Fire.$on("Delete_MoneyAccount", () => {
            setTimeout(() => {
                this.Get_MoneyAccount(this.serverParams.page);
            }, 500);
        });
        
        Fire.$on("Event_MoneyExchange", () => {
            setTimeout(() => {
                this.Get_MoneyAccount(this.serverParams.page);
                this.$bvModal.hide("New_Exchange");
            }, 500);
        });
    },
};
</script>

