<template>
    <div class="main-content">
        <breadcumb :page="$t('show_all_paid_due_at_a_time')" :folder="$t('Reports')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <b-row v-if="!isLoading">
            <b-col md="12">
                <b-card
                    no-body
                    class="card mb-30"
                    header-bg-variant="transparent "
                >
                    <b-tabs
                        active-nav-item-class="nav nav-tabs"
                        content-class="mt-3"
                    >
                        <!-- PaymentSent Table -->
                        <b-tab :title="$t('ProviderPaidDue')">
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
                                    enabled: false,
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
                            </vue-good-table>
                        </b-tab>

                        <!-- PaymentReceived Table -->
                        <b-tab :title="$t('ProviderPaidReturnDue')">
                            <vue-good-table
                                mode="remote"
                                :columns="columns"
                                :search-options="{
                                    enabled: true,
                                    placeholder: 'search table',
                                }"
                                :totalRows="totalRows"
                                :rows="processedDataPaymentReceived"
                                @on-page-change="onPageChange"
                                @on-per-page-change="onPerPageChange"
                                @on-sort-change="onSortChange"
                                @on-search="onSearch"
                                :select-options="{
                                    enabled: false,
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
                            </vue-good-table>
                        </b-tab>
                    </b-tabs>
                </b-card>
            </b-col>
        </b-row>
    </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";
import ECharts from "vue-echarts/components/ECharts.vue";
import jsPDF from "jspdf";
import "jspdf-autotable";
import NProgress from "nprogress";

export default {
    metaInfo: {
        // if no subcomponents specify a metaInfo.title, this title will be used
        title: "Loan",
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
            totalRows: "",
            providerPayAllDue: [],
            providerPayAllReturnDue: [],


           
            search: "",
            limit: "10",
            editmode: false,

            currentCurrencyIndex: 0,

            // paymentReceived
            LoanPaymentReceived: [],
        };
    },
    computed: {
        processedData() {
            return this.providerPayAllDue.map((row) => ({
                ...row,
                amountWithCurrency: `${row.amount}  ${row.code}`,
            }));
        },

        processedDataPaymentReceived() {
            return this.providerPayAllReturnDue.map((row) => ({
                ...row,
                amountWithCurrency: `${row.amount}  ${row.code}`,
            }));
        },

        columns() {
            return [
                {
                    label: this.$t("DATE"),
                    field: "date",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("PERSON"),
                    field: "client_name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("PAID"),
                    field: "amountWithCurrency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },

                {
                    label: this.$t("DETAIL"),
                    field: "details",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("ACCOUNT"),
                    field: "moneyAccountName",
                    tdClass: "text-left",
                    thClass: "text-left",
                },

                
                // {
                //     label: this.$t("Action"),
                //     field: "actions",
                //     html: true,
                //     tdClass: "text-right",
                //     thClass: "text-right",
                //     sortable: false,
                // },
            ];
        },

        // payment Received
        // columnsPaymentReceived() {
        //     return [
        //         {
        //             label: this.$t("DATE"),
        //             field: "payment_date",
        //             tdClass: "text-left",
        //             thClass: "text-left",
        //         },
        //         {
        //             label: this.$t("PERSON"),
        //             field: "loan_people",
        //             tdClass: "text-left",
        //             thClass: "text-left",
        //         },
        //         {
        //             label: this.$t("RECEIVED"),
        //             field: "amountWithCurrency",
        //             tdClass: "text-left",
        //             thClass: "text-left",
        //         },

        //         {
        //             label: this.$t("DETAIL"),
        //             field: "details",
        //             tdClass: "text-left",
        //             thClass: "text-left",
        //         },
        //         {
        //             label: this.$t("Action"),
        //             field: "actions",
        //             html: true,
        //             tdClass: "text-right",
        //             thClass: "text-right",
        //             sortable: false,
        //         },
        //     ];
        // },
    },

    methods: {
        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_All_Due(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_All_Due(1);
            }
        },

        // //---- Event Select Rows
        // selectionChanged({ selectedRows }) {
        //     this.selectedIds = [];
        //     selectedRows.forEach((row, index) => {
        //         this.selectedIds.push(row.id);
        //     });
        // },

        //---- Event on SortChange
        onSortChange(params) {
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: params[0].field,
                },
            });
            this.Get_All_Due(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_All_Due(this.serverParams.page);
        },

        //------------- Submit Validation Create & Edit Currency

        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        //--------------------------Get ALL LoanPaymentSents ---------------------------\\

        Get_All_Due(page) {
            let id = this.$route.params.id;
            axios
                .get(`getAllPaidProviderDue/${id}`)
                .then((response) => {
                    console.log(response.data);
                    this.providerPayAllDue = response.data.providerPayAllDue;
                    this.providerPayAllReturnDue = response.data.providerPayAllReturnDue;
                    this.isLoading = false;
                })
                .catch((response) => {
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_All_Due(1);
    },
};
</script>
