<template>
    <div class="main-content">
        <breadcumb :page="pageTitle" :folder="$t('Settings')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <div v-else>
            <b-row>
                <b-col lg="4" md="6" sm="12">
                    <b-card
                        class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center"
                    >
                        <i class="i-Bank"></i>
                        <div class="content">
                            <p class="text-muted mt-2 mb-0">
                                {{ $t("MoneyAccount") }}
                            </p>
                            <p class="text-primary text-24 line-height-1 mb-2">
                                {{ account.name || "--" }}
                            </p>
                        </div>
                    </b-card>
                </b-col>

                <b-col lg="4" md="6" sm="12">
                    <b-card
                        class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center"
                    >
                        <i class="i-Money-2"></i>
                        <div class="content">
                            <p class="text-muted mt-2 mb-0">
                                {{ $t("Amount") }}
                            </p>
                            <p class="text-primary text-24 line-height-1 mb-2">
                                {{ formatAmount(account.amount) }}
                            </p>
                        </div>
                    </b-card>
                </b-col>

                <b-col lg="4" md="6" sm="12">
                    <b-card
                        class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center"
                    >
                        <i class="i-Money-Bag"></i>
                        <div class="content">
                            <p class="text-muted mt-2 mb-0">
                                {{ $t("currency") }}
                            </p>
                            <p class="text-primary text-24 line-height-1 mb-2">
                                {{ account.currency || "--" }}
                            </p>
                        </div>
                    </b-card>
                </b-col>
            </b-row>

            <b-card class="wrapper">
                <div
                    class="d-flex flex-wrap justify-content-between align-items-center mb-3"
                >
                    <div>
                        <h4 class="mb-1">{{ account.name || $t("MoneyAccount") }}</h4>
                        <p class="text-muted mb-0">{{ $t("Transactions") }}</p>
                    </div>

                    <div class="d-flex flex-wrap">
                        <b-button
                            variant="primary"
                            class="btn-sm m-1"
                            @click="openAdjustmentModal('charge')"
                        >
                            {{ $t("Charge") }}
                        </b-button>
                        <b-button
                            variant="outline-danger"
                            class="btn-sm m-1"
                            @click="openAdjustmentModal('withdraw')"
                        >
                            {{ $t("Withdraw") }}
                        </b-button>
                    </div>
                </div>

                <b-row class="mb-3">
                    <b-col md="6">
                        <div class="border rounded p-3">
                            <div class="text-muted">
                                Income / Charge Total
                            </div>
                            <div class="text-success font-weight-bold">
                                {{ formatAmount(totalIncomeAmount) }}
                                ({{ account.currency || "--" }})
                            </div>
                        </div>
                    </b-col>

                    <b-col md="6">
                        <div class="border rounded p-3">
                            <div class="text-muted">
                                Go Out / Withdraw Total
                            </div>
                            <div class="text-danger font-weight-bold">
                                {{ formatAmount(totalWithdrawAmount) }}
                                ({{ account.currency || "--" }})
                            </div>
                        </div>
                    </b-col>
                </b-row>

                <vue-good-table
                    :columns="columns"
                    :rows="processedTransactions"
                    :search-options="{
                        enabled: true,
                        placeholder: $t('Search_this_table'),
                    }"
                    :pagination-options="{
                        enabled: true,
                        mode: 'records',
                        nextLabel: $t('Next'),
                        prevLabel: $t('Previous'),
                    }"
                    styleClass="table-hover tableOne vgt-table"
                >
                    <template v-slot:table-row="props">
                        <span v-if="props.column.field === 'direction_label'">
                            <span
                                v-if="props.row.direction === 'in'"
                                class="badge badge-outline-success"
                            >
                                {{ props.row.direction_label }}
                            </span>
                            <span
                                v-else
                                class="badge badge-outline-danger"
                            >
                                {{ props.row.direction_label }}
                            </span>
                        </span>
                        <span v-else-if="props.column.field === 'amount_with_currency'">
                            <span
                                :class="
                                    props.row.direction === 'in'
                                        ? 'text-success'
                                        : 'text-danger'
                                "
                            >
                                {{ props.row.amount_with_currency }}
                            </span>
                        </span>
                    </template>
                </vue-good-table>
            </b-card>
        </div>

        <validation-observer ref="adjustmentForm">
            <b-modal
                hide-footer
                size="lg"
                id="moneyAccountAdjustmentModal"
                :title="adjustmentTitle"
                @shown="resetAdjustmentValidation"
            >
                <b-form @submit.prevent="submitAdjustment">
                    <b-row>
                        <b-col md="6">
                            <validation-provider
                                name="date"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('date') + ' ' + '*'"
                                >
                                    <b-form-input
                                        type="date"
                                        v-model="adjustment.date"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="adjustment-date-feedback"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="adjustment-date-feedback"
                                    >
                                        {{ validationContext.errors[0] }}
                                    </b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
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
                                    <b-input-group :append="account.currency">
                                        <b-form-input
                                            v-model.number="adjustment.amount"
                                            :placeholder="$t('Enter_Amount')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="adjustment-amount-feedback"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="adjustment-amount-feedback"
                                    >
                                        {{ validationContext.errors[0] }}
                                    </b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12">
                            <b-form-group :label="$t('Details')">
                                <b-form-textarea
                                    rows="4"
                                    v-model="adjustment.details"
                                    :placeholder="$t('Details')"
                                ></b-form-textarea>
                            </b-form-group>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="submitProcessing"
                            >
                                {{ $t("submit") }}
                            </b-button>

                            <div
                                v-once
                                class="typo__p"
                                v-if="submitProcessing"
                            >
                                <div
                                    class="spinner sm spinner-primary mt-3"
                                ></div>
                            </div>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo() {
        return {
            title: this.pageTitle || this.$t("MoneyAccount"),
        };
    },
    data() {
        return {
            isLoading: true,
            submitProcessing: false,
            account: {
                id: "",
                name: "",
                amount: 0,
                currency: "",
            },
            transactions: [],
            adjustmentMode: "charge",
            adjustment: {
                date: new Date().toISOString().slice(0, 10),
                amount: "",
                details: "",
            },
        };
    },
    computed: {
        pageTitle() {
            return this.account.name || this.$t("MoneyAccount");
        },
        adjustmentTitle() {
            return this.adjustmentMode === "charge"
                ? this.$t("Charge")
                : this.$t("Withdraw");
        },
        processedTransactions() {
            return this.transactions.map((transaction) => ({
                ...transaction,
                type_label: this.localizeTransactionType(transaction.type),
                details_label: this.localizeTransactionDetails(transaction),
                direction_label: this.localizeTransactionDirection(
                    transaction.direction
                ),
                amount_with_currency: `${this.formatAmount(
                    transaction.amount
                )} (${transaction.currency || this.account.currency || ""})`,
            }));
        },
        totalIncomeAmount() {
            return this.transactions
                .filter((transaction) => transaction.direction === "in")
                .reduce(
                    (sum, transaction) =>
                        sum + Number(transaction.amount || 0),
                    0
                );
        },
        totalWithdrawAmount() {
            return this.transactions
                .filter((transaction) => transaction.direction === "out")
                .reduce(
                    (sum, transaction) =>
                        sum + Number(transaction.amount || 0),
                    0
                );
        },
        columns() {
            return [
                {
                    label: this.$t("date"),
                    field: "date",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("type"),
                    field: "type_label",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Reference"),
                    field: "reference",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Party"),
                    field: "party",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Details"),
                    field: "details_label",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Direction"),
                    field: "direction_label",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Amount"),
                    field: "amount_with_currency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
            ];
        },
    },
    methods: {
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        formatAmount(value) {
            const number = Number(value || 0);
            return Number.isNaN(number) ? "0.00" : number.toFixed(2);
        },

        localizeTransactionType(type) {
            const translations = {
                "Opening Balance": "Opening_Balance",
                Charge: "Charge",
                Withdraw: "Withdraw",
                "Sale Payment": "Sale_Payment",
                "Purchase Payment": "Purchase_Payment",
                "Sale Return Payment": "Sale_Return_Payment",
                "Purchase Return Payment": "Purchase_Return_Payment",
                Expense: "Expense_Transaction",
                "Customer Payment Received": "Customer_Payment_Received",
                "Customer Payment Sent": "Customer_Payment_Sent",
                "Provider Payment Received": "Provider_Payment_Received",
                "Provider Payment Sent": "Provider_Payment_Sent",
                "Loan Payment Received": "Loan_Payment_Received",
                "Loan Payment Sent": "Loan_Payment_Sent",
                "Transfer In": "Transfer_In",
                "Transfer Out": "Transfer_Out",
            };

            return translations[type] ? this.$t(translations[type]) : type;
        },

        localizeTransactionDetails(transaction) {
            if (
                transaction &&
                transaction.details === "Money account opening balance"
            ) {
                return this.$t("Opening_Balance_Details");
            }

            return transaction && transaction.details ? transaction.details : "--";
        },

        localizeTransactionDirection(direction) {
            return direction === "in" ? this.$t("In") : this.$t("Out");
        },

        getAdjustmentSuccessMessage() {
            return this.adjustmentMode === "charge"
                ? this.$t("MoneyAccountChargeSuccess")
                : this.$t("MoneyAccountWithdrawSuccess");
        },

        getAdjustmentErrorMessage(error) {
            const message =
                error &&
                error.response &&
                error.response.data &&
                error.response.data.message
                    ? error.response.data.message
                    : "";

            if (message === "Withdraw amount exceeds the current balance.") {
                return this.$t("MoneyAccountWithdrawLimit");
            }

            return this.$t("InvalidData");
        },

        resetAdjustmentState() {
            this.adjustment = {
                date: new Date().toISOString().slice(0, 10),
                amount: "",
                details: "",
            };
        },

        openAdjustmentModal(mode) {
            this.adjustmentMode = mode;
            this.resetAdjustmentState();
            this.$bvModal.show("moneyAccountAdjustmentModal");
        },

        hasAdjustmentValues() {
            return (
                this.adjustment.date !== "" &&
                this.adjustment.date !== null &&
                this.adjustment.date !== undefined &&
                this.adjustment.amount !== "" &&
                this.adjustment.amount !== null &&
                this.adjustment.amount !== undefined
            );
        },

        resetAdjustmentValidation() {
            if (this.$refs.adjustmentForm) {
                this.$refs.adjustmentForm.reset();
            }
        },

        fetchMoneyAccountDetails() {
            this.isLoading = true;
            NProgress.start();
            NProgress.set(0.1);

            axios
                .get(`money_accounts/${this.$route.params.id}/details`)
                .then((response) => {
                    const data =
                        response && response.data ? response.data : {};
                    this.account = data.account || {
                        id: "",
                        name: "",
                        amount: 0,
                        currency: "",
                    };
                    this.transactions = Array.isArray(data.transactions)
                        ? data.transactions
                        : [];
                    this.isLoading = false;
                    NProgress.done();
                })
                .catch((error) => {
                    NProgress.done();
                    this.isLoading = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                    this.$router.push({ name: "moneyAccount" });
                });
        },

        submitAdjustment() {
            if (this.hasAdjustmentValues()) {
                this.submitProcessing = true;

                axios
                    .post(
                        `money_accounts/${this.account.id}/${this.adjustmentMode}`,
                        this.adjustment
                    )
                    .then(() => {
                        this.makeToast(
                            "success",
                            this.getAdjustmentSuccessMessage(),
                            this.$t("Success")
                        );
                        this.submitProcessing = false;
                        this.$bvModal.hide("moneyAccountAdjustmentModal");
                        this.fetchMoneyAccountDetails();
                    })
                    .catch((error) => {
                        this.makeToast(
                            "danger",
                            this.getAdjustmentErrorMessage(error),
                            this.$t("Failed")
                        );
                        this.submitProcessing = false;
                    });
                return;
            }

            this.$refs.adjustmentForm.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                    return;
                }

                this.submitProcessing = true;

                axios
                    .post(
                        `money_accounts/${this.account.id}/${this.adjustmentMode}`,
                        this.adjustment
                    )
                    .then(() => {
                        this.makeToast(
                            "success",
                            this.getAdjustmentSuccessMessage(),
                            this.$t("Success")
                        );
                        this.submitProcessing = false;
                        this.$bvModal.hide("moneyAccountAdjustmentModal");
                        this.fetchMoneyAccountDetails();
                    })
                    .catch((error) => {
                        this.makeToast(
                            "danger",
                            this.getAdjustmentErrorMessage(error),
                            this.$t("Failed")
                        );
                        this.submitProcessing = false;
                    });
            });
        },
    },
    created() {
        this.fetchMoneyAccountDetails();
    },
};
</script>
