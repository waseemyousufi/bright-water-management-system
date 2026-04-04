<template>
  <!-- ============ Body content start ============= -->
  <div
    class="main-content dashboard-ui-refresh"
    :class="{ 'dashboard-dark': isDarkMode }"
  >
    <div v-if="loading" class="loading_page spinner spinner-primary mr-3"></div>
    <div v-else-if="!loading && currentUserPermissions && currentUserPermissions.includes('dashboard')">
      <!-- warehouse -->
      <b-row>
        <b-col lg="4" md="4" sm="12">
          <b-form-group :label="$t('Filter_by_warehouse')">
            <v-select
              @input="Selected_Warehouse"
              v-model="warehouse_id"
              :reduce="label => label.value"
              :placeholder="$t('Choose_Warehouse')"
              :options="warehouses.map(warehouses => ({label: warehouses.name, value: warehouses.id}))"
            />
          </b-form-group>
        </b-col>
      </b-row>

      <b-row>
        <!-- ICON BG -->

        <b-col lg="3" md="6" sm="12">
          <router-link tag="a" class to="/app/sales/list">
            <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
              <i class="i-Full-Cart"></i>
              <div class="content">
                <p class="text-muted mt-2 mb-0">{{$t('Sales')}}</p>
                <p
                  class="text-primary text-24 line-height-1 mb-2"
                >{{currency}} {{report_today.today_sales?report_today.today_sales:0}}</p>
              </div>
            </b-card>
          </router-link>
        </b-col>

        <b-col lg="3" md="6" sm="12">
          <router-link tag="a" class to="/app/purchases/list">
            <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
              <i class="i-Add-Cart"></i>
              <div class="content">
                <p class="text-muted mt-2 mb-0">{{$t('Purchases')}}</p>
                <p
                  class="text-primary text-24 line-height-1 mb-2"
                >{{currency}} {{report_today.today_purchases?report_today.today_purchases:0}}</p>
              </div>
            </b-card>
          </router-link>
        </b-col>

        <b-col lg="3" md="6" sm="12">
          <router-link tag="a" class to="/app/sale_return/list">
            <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
              <i class="i-Right-4"></i>
              <div class="content">
                <p class="text-muted mt-2 mb-0">{{$t('SalesReturn')}}</p>
                <p
                  class="text-primary text-24 line-height-1 mb-2"
                >{{currency}} {{report_today.return_sales?report_today.return_sales:0}}</p>
              </div>
            </b-card>
          </router-link>
        </b-col>

        <b-col lg="3" md="6" sm="12">
          <router-link tag="a" class to="/app/purchase_return/list">
            <b-card class="card-icon-bg card-icon-bg-primary o-hidden mb-30 text-center">
              <i class="i-Left-4"></i>
              <div class="content">
                <p class="text-muted mt-2 mb-0">{{$t('PurchasesReturn')}}</p>
                <p
                  class="text-primary text-24 line-height-1 mb-2"
                >{{currency}} {{report_today.return_purchases?report_today.return_purchases:0}}</p>
              </div>
            </b-card>
          </router-link>
        </b-col>

      </b-row>

      <b-row>
        <b-col lg="8" md="12" sm="12">
          <b-card class="mb-30">
            <h4 class="card-title m-0">{{$t('This_Week_Sales_Purchases')}}</h4>
            <div class="chart-wrapper">
              <div v-once class="typo__p text-right" v-if="loading">
                <div class="spinner sm spinner-primary mt-3"></div>
              </div>
              <v-chart v-if="!loading" :options="echartSales" :autoresize="true"></v-chart>
            </div>
          </b-card>
        </b-col>
        <b-col col lg="4" md="12" sm="12">
          <b-card class="mb-30">
            <h4 class="card-title m-0">{{$t('Top_Selling_Products')}} ({{new Date().getFullYear()}})</h4>
            <div class="chart-wrapper">
              <div v-once class="typo__p text-right" v-if="loading">
                <div class="spinner sm spinner-primary mt-3"></div>
              </div>
              <v-chart v-if="!loading" :options="echartProduct" :autoresize="true"></v-chart>
            </div>
          </b-card>
        </b-col>
      </b-row>

      <b-row>
        <!-- Stock Alert -->
        <div class="col-md-8">
          <div class="card mb-30">
            <div class="card-body p-2">
              <h5 class="card-title border-bottom p-3 mb-2">{{$t('StockAlert')}}</h5>

              <vue-good-table
                :columns="columns_stock"
                styleClass="order-table vgt-table mb-3"
                row-style-class="text-left"
                :rows="stock_alerts"
              >
                <template v-slot:table-row="props">
                  <div v-if="props.column.field == 'stock_alert'">
                    <span class="badge badge-outline-danger">{{props.row.stock_alert}}</span>
                  </div>
                </template>
              </vue-good-table>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card mb-30">
            <div class="card-body p-3">
              <h5
                class="card-title border-bottom p-3 mb-2"
              >{{$t('Top_Selling_Products')}} ({{CurrentMonth}})</h5>

              <vue-good-table
                :columns="columns_products"
                styleClass="order-table vgt-table"
                row-style-class="text-left"
                :rows="products"
              >
                <template v-slot:table-row="props">
                  <div v-if="props.column.field == 'total'">
                    <span>{{currency}} {{formatNumber(props.row.total ,2)}}</span>
                  </div>
                </template>
              </vue-good-table>
            </div>
          </div>
        </div>
      </b-row>

      <b-row>
        <b-col lg="8" md="12" sm="12">
          <b-card class="mb-30">
            <h4 class="card-title m-0">{{$t('Payment_Sent_Received')}}</h4>
            <div class="chart-wrapper">
              <v-chart :options="echartPayment" :autoresize="true"></v-chart>
            </div>
          </b-card>
        </b-col>
        <b-col col lg="4" md="12" sm="12">
          <b-card class="mb-30">
            <h4 class="card-title m-0">{{$t('TopCustomers')}} ({{CurrentMonth}})</h4>
            <div class="chart-wrapper">
              <v-chart :options="echartCustomer" :autoresize="true"></v-chart>
            </div>
          </b-card>
        </b-col>
      </b-row>

      <!-- Last Sales -->
      <b-row>
        <div class="col-md-12">
          <div class="card mb-30">
            <div class="card-body p-0">
              <h5 class="card-title border-bottom p-3 mb-2">{{$t('Recent_Sales')}}</h5>

              <vue-good-table
                v-if="!loading"
                :columns="columns_sales"
                styleClass="order-table vgt-table"
                row-style-class="text-left"
                :rows="sales"
              >
                <template v-slot:table-row="props">
                  <div v-if="props.column.field == 'statut'">
                    <span
                      v-if="props.row.statut == 'completed'"
                      class="badge badge-outline-success"
                    >{{$t('complete')}}</span>
                    <span
                      v-else-if="props.row.statut == 'pending'"
                      class="badge badge-outline-info"
                    >{{$t('Pending')}}</span>
                    <span v-else class="badge badge-outline-warning">{{$t('Ordered')}}</span>
                  </div>

                  <div v-else-if="props.column.field == 'payment_status'">
                    <span
                      v-if="props.row.payment_status == 'paid'"
                      class="badge badge-outline-success"
                    >{{$t('Paid')}}</span>
                    <span
                      v-else-if="props.row.payment_status == 'partial'"
                      class="badge badge-outline-primary"
                    >{{$t('partial')}}</span>
                    <span v-else class="badge badge-outline-warning">{{$t('Unpaid')}}</span>
                  </div>
                </template>
              </vue-good-table>
            </div>
          </div>
        </div>
      </b-row>
    </div>

    <div v-else>
      <h4>{{$t('Welcome_to_your_Dashboard')}}</h4>
    </div>

  </div>
  
  <!-- ============ Body content End ============= -->
</template>
<script>

import ECharts from "vue-echarts/components/ECharts.vue";

// import ECharts modules manually to reduce bundle size
import "echarts/lib/chart/pie";
import "echarts/lib/chart/bar";
import "echarts/lib/chart/line";
import "echarts/lib/component/tooltip";
import "echarts/lib/component/legend";

export default {
  components: {
    "v-chart": ECharts
  },
  metaInfo: {
    // if no subcomponents specify a metaInfo.title, this title will be used
    title: "Dashboard"
  },
  data() {
    return {
      sales: [],
      warehouses: [],
       warehouse_id: "",
      stock_alerts: [],
      report_today: {
        revenue: 0,
        today_purchases: 0,
        today_sales: 0,
        return_sales: 0,
        return_purchases: 0
      },
      products: [],
      CurrentMonth: "",
      loading: true,
      currency:"",
      echartSales: {},
      echartProduct: {},
      echartCustomer: {},
      echartPayment: {}
    };
  },
  computed: {
    storeInstance() {
      return this.$store || (this.$root && this.$root.$store) || null;
    },
    themeMode() {
      if (!this.storeInstance || !this.storeInstance.getters) {
        return {};
      }
      return this.storeInstance.getters.getThemeMode || {};
    },
    isDarkMode() {
      return Boolean(this.themeMode && this.themeMode.dark);
    },
    currentUserPermissions() {
      if (!this.storeInstance || !this.storeInstance.getters) {
        return null;
      }
      return this.storeInstance.getters.currentUserPermissions || null;
    },
    currentUser() {
      if (!this.storeInstance || !this.storeInstance.getters) {
        return {};
      }
      return this.storeInstance.getters.currentUser || {};
    },
    columns_sales() {
      return [
        {
          label: this.$t("Reference"),
          field: "Ref",
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("Customer"),
          field: "client_name",
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("warehouse"),
          field: "warehouse_name",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("Status"),
          field: "statut",
          html: true,
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("Total"),
          field: "GrandTotal",
          // type: "decimal",
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("Paid"),
          field: "paid_amount",
          // type: "decimal",
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("Due"),
          field: "due",
          // type: "decimal",
          tdClass: "gull-border-none text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("PaymentStatus"),
          field: "payment_status",
          html: true,
          sortable: false,
          tdClass: "text-left gull-border-none",
          thClass: "text-left"
        }
      ];
    },
    columns_stock() {
      return [
        {
          label: this.$t("ProductCode"),
          field: "code",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("ProductName"),
          field: "name",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("warehouse"),
          field: "warehouse",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("Quantity"),
          field: "quantity",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("AlertQuantity"),
          field: "stock_alert",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        }
      ];
    },
    columns_products() {
      return [
        {
          label: this.$t("ProductName"),
          field: "name",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("TotalSales"),
          field: "total_sales",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        },
        {
          label: this.$t("TotalAmount"),
          field: "total",
          tdClass: "text-left",
          thClass: "text-left",
          sortable: false
        }
      ];
    }
  },
  methods: {

    normalizeWarehouses(payload) {
      const source = (payload && (payload.warehouses || payload.Warehouses)) || [];
      const list = Array.isArray(source) ? source : Object.values(source || {});

      return list.filter(
        warehouse =>
          warehouse &&
          warehouse.id !== undefined &&
          warehouse.id !== null &&
          warehouse.name !== undefined &&
          warehouse.name !== null
      );
    },

     //---------------------- Event Select Warehouse ------------------------------\\
    // Selected_Warehouse(value) {
    //   if (value === null) {
    //     this.warehouse_id = "";
    //   }
    //   this.all_dashboard_data();
    // },

    Selected_Warehouse(value) {
      this.warehouse_id = value === null ? "" : value;
      this.all_dashboard_data();
    },


    //---------------------------------- Report Dashboard With Echart
    all_dashboard_data() {
      axios
        .get(
          "/dashboard_data?warehouse_id=" + this.warehouse_id)
        .then(response => {

          const responseData = response.data;
          this.currency = responseData.currency;

          this.report_today = responseData.report_dashboard.original.report;
          this.warehouses = this.normalizeWarehouses(responseData);
          this.stock_alerts =
            responseData.report_dashboard.original.stock_alert;
          this.products = responseData.report_dashboard.original.products;
          this.sales = responseData.report_dashboard.original.last_sales;
          var dark_heading = this.isDarkMode ? "#c5d1ee" : "#60708c";

          this.echartCustomer = {
            color: ["#2563eb", "#06b6d4", "#14b8a6", "#22c55e", "#f59e0b", "#f97316", "#ec4899"],
            tooltip: {
              show: true,
              backgroundColor: "rgba(0, 0, 0, .8)"
            },

            formatter: function(params) {
              return `${params.name}: (${params.data.value} sales) (${
                params.percent
              }%)`;
            },

            series: [
              {
                name: "Top Customers",
                type: "pie",
                radius: "50%",
                center: "50%",

                data: responseData.customers.original,
                itemStyle: {
                  emphasis: {
                    shadowBlur: 10,
                    shadowOffsetX: 0,
                    shadowColor: "rgba(0, 0, 0, 0.5)"
                  }
                }
              }
            ]
          };
          this.echartPayment = {
            color: ["#2563eb", "#14b8a6"],
            tooltip: {
              trigger: "axis"
            },
            legend: {
              data: ["Payment sent", "Payment received"]
            },
            grid: {
              left: "3%",
              right: "4%",
              bottom: "3%",
              containLabel: true
            },
            toolbox: {
              feature: {
                saveAsImage: {}
              }
            },
            xAxis: {
              type: "category",
              boundaryGap: false,
              data: responseData.payments.original.days
            },
            yAxis: {
              type: "value"
            },
            series: [
              {
                name: "Payment sent",
                type: "line",
                data: responseData.payments.original.payment_sent
              },
              {
                name: "Payment received",
                type: "line",
                data: responseData.payments.original.payment_received
              }
            ]
          };
          this.echartProduct = {
            color: ["#2563eb", "#06b6d4", "#14b8a6", "#22c55e", "#f59e0b", "#f97316", "#ec4899"],
            tooltip: {
              show: true,
              backgroundColor: "rgba(0, 0, 0, .8)"
            },
            formatter: function(params) {
              return `${params.name}: (${params.value}sales)`;
            },
            series: [
              {
                name: "Top Selling Products",
                type: "pie",
                radius: "50%",
                center: "50%",

                data: responseData.product_report.original,
                itemStyle: {
                  emphasis: {
                    shadowBlur: 10,
                    shadowOffsetX: 0,
                    shadowColor: "rgba(0, 0, 0, 0.5)"
                  }
                }
              }
            ]
          };
          this.echartSales = {
            legend: {
              borderRadius: 0,
              orient: "horizontal",
              x: "right",
              data: ["Sales", "Purchases"]
            },
            grid: {
              left: "8px",
              right: "8px",
              bottom: "0",
              containLabel: true
            },
            tooltip: {
              show: true,

              backgroundColor: "rgba(0, 0, 0, .8)"
            },

            xAxis: [
              {
                type: "category",
                data: responseData.sales.original.days,
                axisTick: {
                  alignWithLabel: true
                },
                splitLine: {
                  show: false
                },
                axisLabel: {
                  color: dark_heading,
                  interval: 0,
                  rotate: 30
                },
                axisLine: {
                  show: true,
                  color: dark_heading,

                  lineStyle: {
                    color: dark_heading
                  }
                }
              }
            ],
            yAxis: [
              {
                type: "value",

                axisLabel: {
                  color: dark_heading
                  // formatter: "${value}"
                },
                axisLine: {
                  show: false,
                  color: dark_heading,

                  lineStyle: {
                    color: dark_heading
                  }
                },
                min: 0,
                splitLine: {
                  show: true,
                  interval: "auto"
                }
              }
            ],

            series: [
              {
                name: "Sales",
                data: responseData.sales.original.data,
                label: { show: false, color: "#2563eb" },
                type: "bar",
                color: "#2563eb",
                smooth: true,
                itemStyle: {
                  emphasis: {
                    shadowBlur: 10,
                    shadowOffsetX: 0,
                    shadowOffsetY: -2,
                    shadowColor: "rgba(0, 0, 0, 0.3)"
                  }
                }
              },
              {
                name: "Purchases",
                data: responseData.purchases.original.data,

                label: { show: false, color: "#14b8a6" },
                type: "bar",
                barGap: 0,
                color: "#14b8a6",
                smooth: true,
                itemStyle: {
                  emphasis: {
                    shadowBlur: 10,
                    shadowOffsetX: 0,
                    shadowOffsetY: -2,
                    shadowColor: "rgba(0, 0, 0, 0.3)"
                  }
                }
              }
            ]
          };
          this.loading = false;
        })
        .catch(response => {});
    },

    //------------------------------Get Month -------------------------\\
    GetMonth() {
      var months = [
        "January",
        "February",
        "March",
        "April",
        "May",
        "June",
        "July",
        "August",
        "September",
        "October",
        "November",
        "December"
      ];
      var now = new Date();
      this.CurrentMonth = months[now.getMonth()];
    },

    //------------------------------Formetted Numbers -------------------------\\
    formatNumber(number, dec) {
      const value = (typeof number === "string"
        ? number
        : number.toString()
      ).split(".");
      if (dec <= 0) return value[0];
      let formated = value[1] || "";
      if (formated.length > dec)
        return `${value[0]}.${formated.substr(0, dec)}`;
      while (formated.length < dec) formated += "0";
      return `${value[0]}.${formated}`;
    }
  },
  async mounted() {
    await this.all_dashboard_data();
    this.GetMonth();
  }
};
</script>

<style scoped lang="scss">
.main-content.dashboard-ui-refresh {
  background: transparent;
  color: var(--app-text);

  :deep(.form-group label) {
    color: var(--app-text-soft);
    font-size: 0.8rem;
    font-weight: 700;
    margin-bottom: 0.35rem;
  }

  :deep(.card) {
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius-md);
    box-shadow: var(--app-shadow-sm);
    background: rgba(255, 255, 255, 0.94);
  }

  :deep(.card-title) {
    color: var(--app-text);
    font-weight: 700;
    letter-spacing: 0;
  }

  :deep(.card-icon-bg),
  :deep(.card-icon-bg-primary) {
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(248, 248, 255, 0.95) 100%);
    border: 1px solid rgba(37, 99, 235, 0.14);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
  }

  :deep(.card-icon-bg:hover),
  :deep(.card-icon-bg-primary:hover) {
    transform: translateY(-2px);
    box-shadow: var(--app-shadow-md);
  }

  :deep(.card-icon-bg i),
  :deep(.card-icon-bg-primary i) {
    color: rgba(37, 99, 235, 0.26);
    opacity: 1;
  }

  :deep(.card-icon-bg .text-primary),
  :deep(.card-icon-bg-primary .text-primary) {
    color: var(--app-primary) !important;
    font-weight: 700;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary) {
    border-color: rgba(14, 165, 233, 0.18) !important;
    background:
      radial-gradient(circle at top right, rgba(14, 165, 233, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(240, 249, 255, 0.96) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary i) {
    color: rgba(14, 165, 233, 0.28) !important;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary .text-primary) {
    color: var(--app-blue) !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary) {
    border-color: rgba(16, 185, 129, 0.18) !important;
    background:
      radial-gradient(circle at top right, rgba(16, 185, 129, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(240, 253, 250, 0.96) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary i) {
    color: rgba(16, 185, 129, 0.28) !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary .text-primary) {
    color: var(--app-green) !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary) {
    border-color: rgba(236, 72, 153, 0.18) !important;
    background:
      radial-gradient(circle at top right, rgba(236, 72, 153, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(253, 242, 248, 0.96) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary i) {
    color: rgba(236, 72, 153, 0.3) !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary .text-primary) {
    color: var(--app-pink) !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary) {
    border-color: rgba(245, 158, 11, 0.18) !important;
    background:
      radial-gradient(circle at top right, rgba(245, 158, 11, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(255, 251, 235, 0.96) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary i) {
    color: rgba(245, 158, 11, 0.3) !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary .text-primary) {
    color: var(--app-orange) !important;
  }

  :deep(.card-icon-bg .text-muted),
  :deep(.card-icon-bg-primary .text-muted) {
    color: var(--app-text-muted) !important;
  }

  :deep(.chart-wrapper) {
    min-height: 300px;
  }

  :deep(.chart-wrapper .echarts) {
    border-top: 1px solid var(--app-border);
    padding-top: 0.85rem;
  }

  :deep(.badge-outline-danger) {
    color: #b91c1c;
    border-color: rgba(239, 68, 68, 0.2);
    background: rgba(239, 68, 68, 0.12);
  }

  :deep(.spinner-primary) {
    background: #2563eb;
    background: linear-gradient(to right, #2563eb 10%, rgba(37, 99, 235, 0) 42%);
  }

  :deep(.spinner-primary:before) {
    background: #06b6d4;
  }

  :deep(.badge-outline-primary) {
    background: rgba(37, 99, 235, 0.08);
    border: 1px solid rgba(37, 99, 235, 0.18);
    color: var(--app-primary);
  }
}

.main-content.dashboard-ui-refresh.dashboard-dark {
  background: transparent;
  color: var(--app-text);

  :deep(.form-group label) {
    color: var(--app-text-muted);
  }

  :deep(.card) {
    border: 1px solid var(--app-border);
    box-shadow: var(--app-shadow-sm);
    background: rgba(16, 26, 46, 0.92);
  }

  :deep(.card-title) {
    color: var(--app-text);
  }

  :deep(.card-icon-bg),
  :deep(.card-icon-bg-primary) {
    background: linear-gradient(180deg, rgba(19, 31, 56, 0.96) 0%, rgba(16, 24, 39, 0.98) 100%);
    border: 1px solid rgba(129, 140, 248, 0.18);
  }

  :deep(.card-icon-bg:hover),
  :deep(.card-icon-bg-primary:hover) {
    box-shadow: var(--app-shadow-md);
  }

  :deep(.card-icon-bg i),
  :deep(.card-icon-bg-primary i) {
    color: rgba(196, 181, 253, 0.28);
    opacity: 1;
  }

  :deep(.card-icon-bg .text-primary),
  :deep(.card-icon-bg-primary .text-primary) {
    color: #67e8f9 !important;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary) {
    border-color: rgba(14, 165, 233, 0.2) !important;
    background:
      radial-gradient(circle at top right, rgba(14, 165, 233, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(16, 26, 46, 0.98) 0%, rgba(10, 25, 47, 0.98) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary i) {
    color: rgba(56, 189, 248, 0.34) !important;
  }

  :deep(.row > div:nth-child(4n + 1) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 1) .card-icon-bg-primary .text-primary) {
    color: #67e8f9 !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary) {
    border-color: rgba(16, 185, 129, 0.2) !important;
    background:
      radial-gradient(circle at top right, rgba(16, 185, 129, 0.16), transparent 28%),
      linear-gradient(180deg, rgba(16, 26, 46, 0.98) 0%, rgba(8, 32, 29, 0.98) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary i) {
    color: rgba(52, 211, 153, 0.34) !important;
  }

  :deep(.row > div:nth-child(4n + 2) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 2) .card-icon-bg-primary .text-primary) {
    color: #6ee7b7 !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary) {
    border-color: rgba(236, 72, 153, 0.22) !important;
    background:
      radial-gradient(circle at top right, rgba(236, 72, 153, 0.18), transparent 28%),
      linear-gradient(180deg, rgba(16, 26, 46, 0.98) 0%, rgba(52, 18, 37, 0.98) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary i) {
    color: rgba(244, 114, 182, 0.34) !important;
  }

  :deep(.row > div:nth-child(4n + 3) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 3) .card-icon-bg-primary .text-primary) {
    color: #f9a8d4 !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary) {
    border-color: rgba(245, 158, 11, 0.22) !important;
    background:
      radial-gradient(circle at top right, rgba(245, 158, 11, 0.18), transparent 28%),
      linear-gradient(180deg, rgba(16, 26, 46, 0.98) 0%, rgba(51, 25, 14, 0.98) 100%) !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg i),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary i) {
    color: rgba(251, 191, 36, 0.34) !important;
  }

  :deep(.row > div:nth-child(4n + 4) .card-icon-bg .text-primary),
  :deep(.row > div:nth-child(4n + 4) .card-icon-bg-primary .text-primary) {
    color: #fcd34d !important;
  }

  :deep(.card-icon-bg .text-muted),
  :deep(.card-icon-bg-primary .text-muted) {
    color: var(--app-text-muted) !important;
  }

  :deep(.chart-wrapper .echarts) {
    border-top: 1px solid var(--app-border);
  }

  :deep(.badge-outline-danger) {
    color: #fecaca;
    border-color: rgba(248, 113, 113, 0.24);
    background: rgba(239, 68, 68, 0.18);
  }
}

@media only screen and (max-width: 991px) {
  .main-content.dashboard-ui-refresh {
    :deep(.chart-wrapper) {
      min-height: 260px;
    }
  }
}

@media only screen and (max-width: 767px) {
  .main-content.dashboard-ui-refresh {
    padding-left: 0.85rem;
    padding-right: 0.85rem;

    :deep(.card) {
      border-radius: 8px;
    }
  }
}
</style>

