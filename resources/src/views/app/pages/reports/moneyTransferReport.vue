<template>
  <div class="main-content">
    <breadcumb :page="$t('MoneyTransfer')" :folder="$t('Reports')"/>
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <vue-good-table
      v-if="!isLoading"
      mode="remote"
      :columns="columns"
      :totalRows="totalRows"
      :rows="processedData"
      @on-page-change="onPageChange"
      @on-per-page-change="onPerPageChange"
      :pagination-options="{
        enabled: true,
        mode: 'records',
        nextLabel: 'next',
        prevLabel: 'prev',
      }"
      styleClass="table-hover tableOne vgt-table"
    >
     <!-- <div slot="table-actions" class="mt-2 mb-3">
        <b-button @click="export_PDF()" size="sm" variant="outline-success ripple m-1">
          <i class="i-File-Copy"></i> PDF
        </b-button>
      </div> -->

     <template v-slot:table-row="props">
      
        <div v-if="props.column.field == 'totals'">
          <span> {{props.row.totals}}</span>
        </div>
      </template>

    </vue-good-table>
    <!-- </b-card> -->
  </div>
</template>

<script>
import NProgress from "nprogress";
import { mapGetters } from "vuex";
import jsPDF from "jspdf";
import "jspdf-autotable";

export default {
  metaInfo: {
    title: "moneyTransfers"
  },
  data() {
    return {
      isLoading: true,
      serverParams: {
        sort: {
          field: "id",
          type: "desc"
        },
        page: 1,
        perPage: 10
      },
      limit: "10",
      totalRows: "",
      moneyTransfers: [],
    };
  },

  computed: {
     ...mapGetters(["currentUser"]),

     processedData() {
            return this.moneyTransfers.map((row) => ({
                ...row,
                fromMoneyAmount: `${row.from_money_amount}  (${row.from_currency_code})`,
                toMoneyAmount: `${row.to_money_amount}  (${row.to_currency_code})`,
            }));
        },
    columns() {
      return [
        {
          label: this.$t("fromMoneyAccount"),
          field: "from_money_account_name",
          tdClass: "text-left",
          thClass: "text-left",
        //   sortable: false
        },
        {
          label: this.$t("toMoneyAccount"),
          field: "to_money_account_name",
          tdClass: "text-left",
          thClass: "text-left",
        //   sortable: false
        },
        {
          label: this.$t("fromMoneyAmount"),
          field: "fromMoneyAmount",
          tdClass: "text-left",
          thClass: "text-left",
        //   sortable: false
        },
        {
          label: this.$t("toMoneyAmount"),
          field: "toMoneyAmount",
          tdClass: "text-left",
          thClass: "text-left",
        //   sortable: false
        },
        //  {
        //   label: this.$t("TotalAmount"),
        //   field: "totals",
        //   tdClass: "text-left",
        //   thClass: "text-left",
        //   sortable: false
        // },
       
      ];
    }
  },

  methods: {

     //----------------------------------- Export PDF ------------------------------\\
    export_PDF() {
      var self = this;
      let pdf = new jsPDF("p", "pt");
      let columns = [
        { title: "Customer Name", dataKey: "name" },
        { title: "Phone", dataKey: "phone" },
        { title: "Email", dataKey: "email" },
        { title: "Total Sales", dataKey: "total_sales" },
        { title: "Total Amount", dataKey: "totals" },
      ];
      pdf.autoTable(columns, self.moneyTransfers);
      pdf.text("Top moneyTransfers", 40, 25);
      pdf.save("Top_moneyTransfers.pdf");
    },

    //---- update Params Table
    updateParams(newProps) {
      this.serverParams = Object.assign({}, this.serverParams, newProps);
    },

    //---- Event Page Change
    onPageChange({ currentPage }) {
      if (this.serverParams.page !== currentPage) {
        this.updateParams({ page: currentPage });
        this.Get_top_moneyTransfers(currentPage);
      }
    },

    //---- Event Per Page Change
    onPerPageChange({ currentPerPage }) {
      if (this.limit !== currentPerPage) {
        this.limit = currentPerPage;
        this.updateParams({ page: 1, perPage: currentPerPage });
        this.Get_top_moneyTransfers(1);
      }
    },

    //----------------------------- Get_top_moneyTransfers-------------------\\
    Get_top_moneyTransfers(page) {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get(
          "report/moneyTransferReport?page=" +
            page +
            "&limit=" +
            this.limit
        )
        .then(response => {
          this.moneyTransfers = response.data.moneyAccountTransferReport;
          this.totalRows = response.data.totalRows;
          // Complete the animation of theprogress bar.
          NProgress.done();
          this.isLoading = false;
        })
        .catch(response => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
    }
  }, //end Methods

  //----------------------------- Created function------------------- \\

  created: function() {
    this.Get_top_moneyTransfers(1);
  }
};
</script>
