<template>
    <div class="main-content">
        <breadcumb :page="$t('Expense_Lists')" :folder="$t('Expenses')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>
        <div v-else>
            <!-- :search-options="{
                    enabled: true,
                    placeholder: $t('Search_this_table'),
                }" -->
            <!-- <b-col md="12" class="text-center">
                <date-range-picker
                    v-model="dateRange"
                    :startDate="startDate"
                    :endDate="endDate"
                    @update="Submit_filter_dateRange"
                    :locale-data="locale"
                >
                    <template v-slot:input="picker" style="min-width: 350px">
                        {{ picker.startDate.toJSON().slice(0, 10) }} -
                        {{ picker.endDate.toJSON().slice(0, 10) }}
                    </template>
                </date-range-picker>
            </b-col> -->
            <b-col md="12" class="text-center" v-if="!isLoading">
                <date-range-picker
                    v-model="dateRange"
                    :startDate="startDate"
                    :endDate="endDate"
                    @update="Submit_filter_dateRange"
                    :locale-data="locale"
                >
                    <template v-slot:input="picker" style="min-width: 350px">
                        {{ picker.startDate.toJSON().slice(0, 10) }} -
                        {{ picker.endDate.toJSON().slice(0, 10) }}
                    </template>
                </date-range-picker>
            </b-col>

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
                styleClass="tableOne table-hover vgt-table"
            >
                <template v-slot:table-actions>
                <div class="mt-2 mb-3">
                    <b-button
                        variant="outline-info ripple m-1"
                        size="sm"
                        v-b-toggle.sidebar-right
                    >
                        <i class="i-Filter-2"></i>
                        {{ $t("Filter") }}
                    </b-button>
                    <!-- <b-button
                        @click="Expense_PDF()"
                        size="sm"
                        variant="outline-success ripple m-1"
                    >
                        <i class="i-File-Copy"></i> PDF
                    </b-button>
                    <vue-excel-xlsx
                        class="btn btn-sm btn-outline-danger ripple m-1"
                        :data="expenses"
                        :columns="columns"
                        :file-name="'Expenses'"
                        :file-type="'xlsx'"
                        :sheet-name="'Expenses'"
                    >
                        <i class="i-File-Excel"></i> EXCEL
                    </vue-excel-xlsx>
                    <router-link
                        class="btn-sm btn btn-primary ripple btn-icon m-1"
                        v-if="
                            currentUserPermissions &&
                            currentUserPermissions.includes('expense_add')
                        "
                        to="/app/expenses/store"
                    >
                        <span class="ul-btn__icon">
                            <i class="i-Add"></i>
                        </span>
                        <span class="ul-btn__text ml-1">{{ $t("Add") }}</span>
                    </router-link> -->
                </div>
                </template>
            </vue-good-table>
        </div>

        <!-- Multiple Filters -->
        <b-sidebar
            id="sidebar-right"
            ref="filterSidebar"
            :title="$t('Filter')"
            bg-variant="white"
            right
            :z-index="10000"
            shadow
        >
            <div class="px-3 py-2">
                <b-row>
                    <!-- date  -->
                    <!-- <b-col md="12">
                        <b-form-group :label="$t('date')">
                            <b-form-input
                                type="date"
                                v-model="Filter_date"
                            ></b-form-input>
                        </b-form-group>
                    </b-col> -->

                    <!-- Reference  -->
                    <!-- <b-col md="12">
                        <b-form-group :label="$t('Reference')">
                            <b-form-input
                                label="Reference"
                                :placeholder="$t('Reference')"
                                v-model="Filter_Ref"
                            ></b-form-input>
                        </b-form-group>
                    </b-col> -->

                    <!-- warehouse  -->
                    <b-col md="12">
                        <b-form-group :label="$t('warehouse')">
                            <v-select
                                :reduce="(label) => label.value"
                                :placeholder="$t('Choose_Warehouse')"
                                v-model="Filter_warehouse"
                                :options="
                                    warehouses.map((warehouses) => ({
                                        label: warehouses.name,
                                        value: warehouses.id,
                                    }))
                                "
                            />
                        </b-form-group>
                    </b-col>

                    <!-- Expense_Category  -->
                    <b-col md="12">
                        <b-form-group :label="$t('Expense_Category')">
                            <v-select
                                :reduce="(label) => label.value"
                                :placeholder="$t('Choose_Category')"
                                v-model="Filter_category"
                                :options="
                                    expense_Category.map(
                                        (expense_Category) => ({
                                            label: expense_Category.name,
                                            value: expense_Category.id,
                                        })
                                    )
                                "
                            />
                        </b-form-group>
                    </b-col>

                    <b-col md="6" sm="12">
                        <b-button
                            @click="Get_Expenses(serverParams.page)"
                            variant="primary m-1"
                            size="sm"
                            block
                        >
                            <i class="i-Filter-2"></i>
                            {{ $t("Filter") }}
                        </b-button>
                    </b-col>
                    <b-col md="6" sm="12">
                        <b-button
                            @click="Reset_Filter()"
                            variant="danger m-1"
                            size="sm"
                            block
                        >
                            <i class="i-Power-2"></i>
                            {{ $t("Reset") }}
                        </b-button>
                    </b-col>
                </b-row>
            </div>
        </b-sidebar>
    </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";
import NProgress from "nprogress";
import jsPDF from "jspdf";
import DateRangePicker from "vue2-daterange-picker";
//you need to import the CSS manually
import "vue2-daterange-picker/dist/vue2-daterange-picker.css";
import moment from "moment";
import "jspdf-autotable";

export default {
    metaInfo: {
        title: "Expense",
    },
    components: { DateRangePicker },
    data() {
        return {
            isLoading: true,
            serverParams: {
                columnFilters: {},
                sort: {
                    field: "id",
                    type: "desc",
                },
                page: 1,
                perPage: 10,
            },
            rows: [
                {
                    category_name: "Total",

                    children: [],
                },
            ],
            selectedIds: [],
            totalRows: "",
            search: "",
            limit: "10",
            totalExpense: 0,

            Filter_date: "",
            startDateNew: '',
            endDateNew: '',
            Filter_Ref: "",
            today_mode: true,
            startDate: "",
            endDate: "",

            dateRange: {
                startDate: "",
                endDate: "",
            },
            locale: {
                //separator between the two ranges apply
                Label: "Apply",
                cancelLabel: "Cancel",
                weekLabel: "W",
                customRangeLabel: "Custom Range",
                daysOfWeek: moment.weekdaysMin(),
                //array of days - see moment documenations for details
                monthNames: moment.monthsShort(), //array of month names - see moment documenations for details
                firstDay: 1, //ISO first day of week - see moment documenations for details
            },

            Filter_warehouse: "",
            Filter_category: "",
            // expenses: [],
            warehouses: [],
            expense_Category: [],
        };
    },

    computed: {
        ...mapGetters(["currentUserPermissions", "currentUser"]),
        columns() {
            return [
                // {
                //     label: this.$t("date"),
                //     field: "date",
                //     tdClass: "text-left",
                //     thClass: "text-left",
                // },
                // {
                //     label: this.$t("Reference"),
                //     field: "Ref",
                //     tdClass: "text-left",
                //     thClass: "text-left",
                // },
                {
                    label: this.$t("CategoryName"),
                    field: "category_name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Amount"),
                    field: "amount",
                    headerField: this.sumCount,
                    // type: "decimal",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                // {
                //     label: this.$t("Categorie"),
                //     field: "category_name",
                //     tdClass: "text-left",
                //     thClass: "text-left",
                // },
                // {
                //     label: this.$t("warehouse"),
                //     field: "warehouse_name",
                //     tdClass: "text-left",
                //     thClass: "text-left",
                // },
            ];
        },
    },

    methods: {
        sumCount(rowObj) {
            // let sum = 0;
            // for (let i = 0; i < rowObj.children.length; i++) {
            //   sum += rowObj.children[i].montant;
            // }
            return this.totalExpense;
        },

        //---------------------- Expenses PDF -------------------------------\\
        Expense_PDF() {
            var self = this;

            let pdf = new jsPDF("p", "pt");
            let columns = [
                { title: "Date", dataKey: "date" },
                { title: "Reference", dataKey: "Ref" },
                { title: "Amount", dataKey: "amount" },
                { title: "Category", dataKey: "category_name" },
                { title: "Warehouse", dataKey: "warehouse_name" },
            ];
            pdf.autoTable(columns, self.expenses);
            pdf.text("Expense List", 40, 25);
            pdf.save("Expense_List.pdf");
        },

        //------ update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_Expenses(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_Expenses(1);
            }
        },

        //---- Event Select Rows
        selectionChanged({ selectedRows }) {
            this.selectedIds = [];
            selectedRows.forEach((row, index) => {
                this.selectedIds.push(row.id);
            });
        },

        //------ Event Sort Change
        onSortChange(params) {
            let field = "";
            if (params[0].field == "warehouse_name") {
                field = "warehouse_id";
            } else if (params[0].field == "category_name") {
                field = "expense_category_id";
            } else {
                field = params[0].field;
            }
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: field,
                },
            });
            this.Get_Expenses(this.serverParams.page);
        },

        //------ Event Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_Expenses(this.serverParams.page);
        },

        //------ Reset Filter
        Reset_Filter() {
            this.search = "";
            this.Filter_date = "";
            this.Filter_Ref = "";
            this.Filter_warehouse = "";
            this.Filter_category = "";
            this.Get_Expenses(this.serverParams.page);
        },

        // Simply replaces null values with strings=''
        setToStrings() {
            if (this.Filter_warehouse === null) {
                this.Filter_warehouse = "";
            } else if (this.Filter_category === null) {
                this.Filter_category = "";
            }
        },

        //----------------------------- Submit Date Picker -------------------\\
        Submit_filter_dateRange() {
            // var self = this;
    
            this.startDateNew = this.dateRange.startDate.toJSON().slice(0, 10);
            this.endDateNew = this.dateRange.endDate.toJSON().slice(0, 10);

            // console.log(this.startDate, this.endDate);
//             console.log(this.startDate,
// this.endDate , this.dateRange, this.startDate, this.endDate)
            this.Get_Expenses(1);


        },

        get_data_loaded() {
            // var self = this;
            if (this.today_mode) {
                let today = new Date();

                this.startDate = today.getFullYear();
                this.endDate = new Date().toJSON().slice(0, 10);

                this.dateRange.startDate = today.getFullYear();
                this.dateRange.endDate = new Date().toJSON().slice(0, 10);
            }
        },

        get_current_date(){
            let today = new Date();

            this.startDateNew =today.getFullYear();
            this.endDateNew =new Date().toJSON().slice(0, 10);

        },

        //------------------------------------------------ Get All Expense -------------------------------\\
        Get_Expenses(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.setToStrings();
            this.get_data_loaded();

            console.log(this.startDateNew,this.endDateNew);
            axios
                .get(
                    "report/expense_report?page=" +
                        page +
                        "&Ref=" +
                        this.Filter_Ref +
                        "&warehouse_id=" +
                        this.Filter_warehouse +
                        "&from=" +
                        this.startDateNew +
                        "&to=" +
                        this.endDateNew +
                        "&expense_category_id=" +
                        this.Filter_category +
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
                    this.rows[0].children = response.data.expenses;
                    this.totalExpense = response.data.totalExpense;
                    this.expense_Category = response.data.Expenses_category;
                    this.warehouses = response.data.warehouses || response.data.Warehouses || [];
                    this.totalRows = response.data.totalRows;

                    if (this.$refs.filterSidebar) {
                        this.$refs.filterSidebar.hide();
                    }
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
    },

    //----------------------------- Created function-------------------
    created: function () {
        this.get_current_date();
        this.Get_Expenses(1);

        Fire.$on("Delete_Expense", () => {
            setTimeout(() => {
                // Complete the animation of theprogress bar.
                NProgress.done();
                this.Get_Expenses(this.serverParams.page);
            }, 500);
        });
    },
};
</script>

