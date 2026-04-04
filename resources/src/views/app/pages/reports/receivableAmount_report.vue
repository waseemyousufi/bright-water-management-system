<template>
    <div class="main-content">
        <breadcumb :page="$t('ReceivableAmount')" :folder="$t('Reports')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <b-card class="wrapper" v-if="!isLoading">
            <vue-good-table
                mode="remote"
                :columns="columns"
                :totalRows="totalRows"
                :rows="rows"
                :group-options="{
                    enabled: true,
                    headerPosition: 'bottom',
                }"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
                :search-options="{
                    placeholder: $t('Search_this_table'),
                    enabled: true,
                }"
                :pagination-options="{
                    enabled: true,
                    mode: 'records',
                    nextLabel: 'next',
                    prevLabel: 'prev',
                }"
                styleClass="tableOne table-hover vgt-table mt-3"
            >
                <template v-slot:table-actions>
                <div class="mt-2 mb-3">
                    <b-button
                        @click="Product_PDF()"
                        size="sm"
                        variant="outline-success m-1"
                    >
                        <i class="i-File-Copy"></i> PDF
                    </b-button>
                </div>
                </template>
            </vue-good-table>
        </b-card>
    </div>
</template>

<script>
import NProgress from "nprogress";
import { mapActions, mapGetters } from "vuex";
import jsPDF from "jspdf";
import "jspdf-autotable";

export default {
    metaInfo: {
        title: "Receivable Amount List",
    },
    data() {
        return {
            isLoading: true,
            serverParams: {
                sort: {
                    field: "id",
                    type: "desc",
                },
                page: 1,
                perPage: 10,
            },
            limit: "10",
            search: "",
            totalAmount: 0,
            totalPaid: 0,
            totalSaleDue: 0,
            totalSaleReturnDue: 0,
            totalClientCashDue: 0,
            totalRows: "",
            clients: [],
            client: {},
            rows: [
                {
                    total_sales: "Total",

                    children: [],
                },
            ],
        };
    },

    computed: {
        ...mapGetters(["currentUser"]),
        columns() {
            return [
                {
                    label: this.$t("CustomerName"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Phone"),
                    field: "phone",
                    tdClass: "text-left",
                    thClass: "text-left",
                },

                {
                    label: this.$t("Total_Sale_Due"),
                    field: "due",
                    // type: "decimal",
                    headerField: this.sumCount3,
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false,
                },
                {
                    label: this.$t("Total_Sell_Return_Due"),
                    field: "return_Due",
                    // type: "decimal",
                    headerField: this.sumCount4,
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false,
                },
                {
                    label: this.$t("total_cash_balance"),
                    field: "cash_balance",
                    // type: "decimal",
                    headerField: this.sumCount5,
                    tdClass: "text-left",
                    thClass: "text-left",
                    sortable: false,
                },
                // {
                //   label: this.$t("Action"),
                //   field: "actions",
                //   html: true,
                //   tdClass: "text-right",
                //   thClass: "text-right",
                //   sortable: false
                // }
            ];
        },
    },

    methods: {
        // Product_PDF() {
        //   var self = this;

        //   let pdf = new jsPDF("p", "pt");
        //   let columns = [
        //     { title: "name", dataKey: "name" },
        //     { title: "phone", dataKey: "phone" },
        //     { title: "due", dataKey: "due" },
        //     { title: "return due", dataKey: "return due" },

        //   ];
        //   pdf.autoTable(columns, self.clients);
        //   pdf.text("Product List", 40, 25);
        //   pdf.save("Product_List.pdf");
        // },

        Product_PDF() {
            var self = this;

            let pdf = new jsPDF("p", "pt");
            let columns = [
                { title: "Name", dataKey: "name" },
                { title: "Phone", dataKey: "phone" },
                { title: "Total Sale Due", dataKey: "due" },
                { title: "Total Sell Return Due", dataKey: "return_due" }, // Make sure this matches the property name in your data source
            ];
            pdf.autoTable(columns, self.clients, { startY: 40 });
            pdf.text("Receivable Amount List", 40, 25);
            pdf.save("Receivable_Amount.pdf");
        },
        sumCount3(rowObj) {
            return this.totalSaleDue;
        },

        sumCount4(rowObj) {
            // let sum = 0;
            // for (let i = 0; i < rowObj.children.length; i++) {
            //   sum += rowObj.children[i].return_Due;
            // }
            // return sum;
            return this.totalSaleReturnDue;
        },

        sumCount5(rowObj) {
            return this.totalClientCashDue;
        },

        //--------------------------- Download_PDF-------------------------------\\
        // Download_PDF(client, id) {
        //   // Start the progress bar.
        //   NProgress.start();
        //   NProgress.set(0.1);

        //   axios
        //     .get("report/client_pdf/" + id, {
        //       responseType: "blob", // important
        //       headers: {
        //         "Content-Type": "application/json"
        //       }
        //     })
        //     .then(response => {
        //       const url = window.URL.createObjectURL(new Blob([response.data]));
        //       const link = document.createElement("a");
        //       link.href = url;
        //       link.setAttribute("download", "report-" + client.name + ".pdf");
        //       document.body.appendChild(link);
        //       link.click();
        //       // Complete the animation of the  progress bar.
        //       setTimeout(() => NProgress.done(), 500);
        //     })
        //     .catch(() => {
        //       // Complete the animation of the  progress bar.
        //       setTimeout(() => NProgress.done(), 500);
        //     });
        // },

        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_Client_Report(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_Client_Report(1);
            }
        },

        //---- Event on Sort Change
        onSortChange(params) {
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: params[0].field,
                },
            });
            this.Get_Client_Report(this.serverParams.page);
        },

        //---- Event on Search

        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_Client_Report(this.serverParams.page);
        },

        //------------------------------Formetted Numbers -------------------------\\
        formatNumber(number, dec) {
            const value = (
                typeof number === "string" ? number : number.toString()
            ).split(".");
            if (dec <= 0) return value[0];
            let formated = value[1] || "";
            if (formated.length > dec)
                return `${value[0]}.${formated.substr(0, dec)}`;
            while (formated.length < dec) formated += "0";
            return `${value[0]}.${formated}`;
        },

        //--------------------------- Get Customer Report -------------\\

        Get_Client_Report(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    "report/clientReceivable?page=" +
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
                    console.log(response);
                    this.clients = response.data.report;
                    // this.totalRows = response.data.totalRows;
                    this.rows[0].children = this.clients;
                    // this.totalAmount = response.data.totalAmount;
                    // this.totalPaid = response.data.totalPaid;
                    this.totalSaleDue = response.data.totalSaleDue;
                    this.totalSaleReturnDue = response.data.totalSaleReturnDue;
                    this.totalClientCashDue = response.data.totalClientCashDue;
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
    }, //end Methods

    //----------------------------- Created function------------------- \\

    created: function () {
        this.Get_Client_Report(1);
    },
};
</script>
