<template>
    <div class="main-content">
        <breadcumb :page="$t('Loan')" :folder="$t('Reports')" />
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
                        <b-tab :title="$t('Payment_Sent')">
                            <b-row v-if="!isLoading">
                                <b-col md="12" class="text-center">
                                    <date-range-picker
                                        v-model="dateRange"
                                        :startDate="startDate"
                                        :endDate="endDate"
                                        @update="Submit_filter_dateRange"
                                        :locale-data="locale"
                                    >
                                        <template
                                            v-slot:input="picker"
                                            style="min-width: 350px"
                                        >
                                            {{
                                                picker.startDate
                                                    .toJSON()
                                                    .slice(0, 10)
                                            }}
                                            -
                                            {{
                                                picker.endDate
                                                    .toJSON()
                                                    .slice(0, 10)
                                            }}
                                        </template>
                                    </date-range-picker>
                                </b-col>

                                <!-- warehouse -->
                                <b-col lg="3" md="6" sm="12">
                                    <b-form-group :label="$t('warehouse')">
                                        <v-select
                                            @input="Selected_Warehouse"
                                            v-model="Filter_warehouse"
                                            :reduce="(label) => label.value"
                                            :placeholder="$t('All_Warehouses')"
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

                                <b-col md="12" class="mt-4">
                                    <b-row>
                                        <!-- /.Total Sales -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        <span class="bold"
                                                            >({{
                                                                infos.sales
                                                                    ? infos
                                                                          .sales
                                                                          .totRecord
                                                                    : 0
                                                            }})</span
                                                        >
                                                        {{ $t("Sales") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.sales
                                                                    ? infos
                                                                          .sales
                                                                          .sum
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->
                                        <!-- /.Total Purchases -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        <span class="bold"
                                                            >({{
                                                                infos.purchases
                                                                    ? infos
                                                                          .purchases
                                                                          .totRecord
                                                                    : 0
                                                            }})</span
                                                        >
                                                        {{ $t("Purchases") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.purchases
                                                                    ? infos
                                                                          .purchases
                                                                          .sum
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->
                                        <!-- /.Total Returns Sales -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        <span class="bold"
                                                            >({{
                                                                infos.returns_sales
                                                                    ? infos
                                                                          .returns_sales
                                                                          .totRecord
                                                                    : 0
                                                            }})</span
                                                        >
                                                        {{ $t("SalesReturn") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.returns_sales
                                                                    ? infos
                                                                          .returns_sales
                                                                          .sum
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->
                                        <!-- /.Total Returns Purchases -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        <span class="bold"
                                                            >({{
                                                                infos.returns_purchases
                                                                    ? infos
                                                                          .returns_purchases
                                                                          .totRecord
                                                                    : 0
                                                            }})</span
                                                        >
                                                        {{
                                                            $t(
                                                                "PurchasesReturn"
                                                            )
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.returns_purchases
                                                                    ? infos
                                                                          .returns_purchases
                                                                          .sum
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>

                                        <!-- /.col -->
                                        <!-- /.Expense -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        <span class="bold">{{
                                                            $t("Expenses")
                                                        }}</span>
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.expenses
                                                                    ? infos
                                                                          .expenses
                                                                          .sum
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>

                                        <!-- /.Revenue -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{ $t("Revenue") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.total_revenue
                                                                    ? infos.total_revenue
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>

                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.sales
                                                                        ? infos
                                                                              .sales
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Sales") }}) - (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.returns_sales
                                                                        ? infos
                                                                              .returns_sales
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("SalesReturn") }})
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>

                                        <!-- /.Profit Using FIFO METHOD -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t("ProfitNet")
                                                        }}
                                                        (Using FIFO METHOD)
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.profit_fifo
                                                                    ? infos.profit_fifo
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>

                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.sales
                                                                        .sum
                                                                        ? infos
                                                                              .sales
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Sales") }}) - (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.product_cost_fifo
                                                                        ? infos.product_cost_fifo
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t("Product_Cost")
                                                        }}) -(

                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos
                                                                        .expenses
                                                                        .sum
                                                                        ? infos
                                                                              .expenses
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Expenses") }}
                                                        )
                                                    </p>
                                                </div>

                                                <!-- <div class="card-footer">
                  <p>
                    (
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.sales?infos.sales.sum:0),2)}}</span>
                    {{$t('Sales')}})
                    - (
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.product_cost_fifo?infos.product_cost_fifo:0),2)}}</span>
                    {{$t('Product_Cost')}})
              
                  </p>
                </div> -->
                                            </div>
                                        </b-col>

                                        <!-- /.Profit Using FIFO METHOD -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t("ProfitNet")
                                                        }}
                                                        (Using Average Cost)
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.profit_average_cost
                                                                    ? infos.profit_average_cost
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.sales
                                                                        .sum
                                                                        ? infos
                                                                              .sales
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Sales") }}) - (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.total_average_cost
                                                                        ? infos.total_average_cost
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t("Product_Cost")
                                                        }}) -(

                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos
                                                                        .expenses
                                                                        .sum
                                                                        ? infos
                                                                              .expenses
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Expenses") }}
                                                        )
                                                    </p>
                                                </div>

                                                <!-- <div class="card-footer">
                  <p>
                    (
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.sales?infos.sales.sum:0),2)}}</span>
                    {{$t('Sales')}})
                    - (
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.total_average_cost?infos.total_average_cost:0),2)}}</span>
                    {{$t('Product_Cost')}})
              
                  </p>
                </div> -->
                                            </div>
                                        </b-col>
                                        <!-- /.Paiements Received -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t(
                                                                "PaiementsReceived"
                                                            )
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.payment_received
                                                                    ? infos.payment_received
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>

                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.paiement_sales
                                                                        ? infos
                                                                              .paiement_sales
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t("PaymentsSales")
                                                        }}
                                                        +
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.PaymentPurchaseReturns
                                                                        ? infos
                                                                              .PaymentPurchaseReturns
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "PurchasesReturn"
                                                            )
                                                        }})
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.Paiements Sent -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t("PaiementsSent")
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.payment_sent
                                                                    ? infos.payment_sent
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.paiement_purchases
                                                                        ? infos
                                                                              .paiement_purchases
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "PaymentsPurchases"
                                                            )
                                                        }}
                                                        +
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.PaymentSaleReturns
                                                                        ? infos
                                                                              .PaymentSaleReturns
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("SalesReturn") }})
                                                        +
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.expenses
                                                                        ? infos
                                                                              .expenses
                                                                              .sum
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Expenses") }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.Paiements Net -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{ $t("PaiementsNet") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.paiement_net
                                                                    ? infos.paiement_net
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.payment_received
                                                                        ? infos.payment_received
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Recieved") }}
                                                        -
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.payment_sent
                                                                        ? infos.payment_sent
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{ $t("Sent") }})
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.Cash Net -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{ $t("TotalCash") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.totalCashAmount
                                                                    ? infos.totalCashAmount
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <p>
                                                        <span class="bold">
                                                            {{
                                                                infos.cashWithDifferentCurrency
                                                                    ? infos.cashWithDifferentCurrency
                                                                    : ""
                                                            }}</span
                                                        >
                                                        <!-- - -->
                                                        <!-- <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.payment_sent?infos.payment_sent:0),2)}}</span>
                    {{$t('Sent')}}) -->
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.Total product cost -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t(
                                                                "TotalProductCost"
                                                            )
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.total_product_cost
                                                                    ? infos.total_product_cost
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <!-- <div class="card-footer">
                  <p>
                    (
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.payment_received?infos.payment_received:0),2)}}</span>
                    {{$t('Recieved')}}
                    -
                    <span
                      class="bold"
                    >{{currency}} {{formatNumber((infos.payment_sent?infos.payment_sent:0),2)}}</span>
                    {{$t('Sent')}})
                  </p>
                </div> -->
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.col -->

                                        <!-- /.Total product cost -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t(
                                                                "TotalPayableAmount"
                                                            )
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.payable_amount
                                                                    ? infos.payable_amount
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.col -->

                                        <!-- /.Total product cost -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{
                                                            $t(
                                                                "TotalReceivableAmount"
                                                            )
                                                        }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.receivable_amount
                                                                    ? infos.receivable_amount
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->

                                        <!-- /.col -->

                                        <!-- /.Total product cost -->
                                        <b-col md="4" sm="12">
                                            <div
                                                class="card card-icon text-center mb-30"
                                            >
                                                <div class="card-body">
                                                    <i
                                                        class="i-Data-Upload"
                                                    ></i>
                                                    <p
                                                        class="text-muted mt-2 mb-2"
                                                    >
                                                        {{ $t("TotalAsset") }}
                                                    </p>
                                                    <p
                                                        class="text-primary text-24 line-height-1 m-0"
                                                    >
                                                        {{ currency }}
                                                        {{
                                                            formatNumber(
                                                                infos.total_asset
                                                                    ? infos.total_asset
                                                                    : 0,
                                                                2
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <p>
                                                        (
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.total_product_cost
                                                                        ? infos.total_product_cost
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "Total product costs"
                                                            )
                                                        }}
                                                        -
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.payable_amount
                                                                        ? infos.payable_amount
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "Total Payable Amount"
                                                            )
                                                        }}

                                                        +
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.receivable_amount
                                                                        ? infos.receivable_amount
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "Total Receivable Amount"
                                                            )
                                                        }}) +
                                                        <span class="bold"
                                                            >{{ currency }}
                                                            {{
                                                                formatNumber(
                                                                    infos.totalCashAmount
                                                                        ? infos.totalCashAmount
                                                                        : 0,
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                        {{
                                                            $t(
                                                                "Total Cash Amount"
                                                            )
                                                        }})
                                                    </p>
                                                </div>
                                            </div>
                                        </b-col>
                                        <!-- /.col -->
                                    </b-row>
                                </b-col>
                            </b-row>
                        </b-tab>

                        <!-- PaymentReceived Table -->
                        <b-tab :title="$t('Profit')">
                            <h1>hello</h1>
                        </b-tab>
                    </b-tabs>
                </b-card>
            </b-col>
        </b-row>
    </div>
</template>

<script>
import NProgress from "nprogress";
import { mapActions, mapGetters } from "vuex";
import DateRangePicker from "vue2-daterange-picker";
//you need to import the CSS manually
import "vue2-daterange-picker/dist/vue2-daterange-picker.css";
import moment from "moment";

export default {
    metaInfo: {
        title: "Profit & Loss",
    },
    components: { DateRangePicker },
    data() {
        return {
            isLoading: true,
            currency: "",
            infos: [],
            today_mode: true,
            Filter_warehouse: "",
            warehouses: [],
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
        };
    },

    computed: {
        ...mapGetters(["currentUser"]),
    },

    methods: {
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

        //----------------------------- Submit Date Picker -------------------\\
        Submit_filter_dateRange() {
            var self = this;
            self.startDate = self.dateRange.startDate.toJSON().slice(0, 10);
            self.endDate = self.dateRange.endDate.toJSON().slice(0, 10);
            self.ProfitAndLoss();
        },

        get_data_loaded() {
            var self = this;
            if (self.today_mode) {
                let today = new Date();

                self.startDate = today.getFullYear();
                self.endDate = new Date().toJSON().slice(0, 10);

                self.dateRange.startDate = today.getFullYear();
                self.dateRange.endDate = new Date().toJSON().slice(0, 10);
            }
        },

        //----------------------------- Profit And Loss-------------------\\
        ProfitAndLoss() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.get_data_loaded();

            axios
                .get(
                    "report/profit_and_loss?to=" +
                        this.endDate +
                        "&from=" +
                        this.startDate +
                        "&warehouse_id=" +
                        this.Filter_warehouse
                )
                .then((response) => {
                    this.infos = response.data.data;
                    this.warehouses = response.data.warehouses || response.data.Warehouses || [];
                    // Complete the animation of theprogress bar.
                    this.currency = response.data.currency;
                    NProgress.done();
                    this.isLoading = false;
                    this.today_mode = false;
                })
                .catch((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    setTimeout(() => {
                        this.isLoading = false;
                        this.today_mode = false;
                    }, 500);
                });
        },
        //---------------------- Event Select Warehouse ------------------------------\\
        Selected_Warehouse(value) {
            this.isLoading = true;
            if (value === null) {
                this.Filter_warehouse = "";
            }
            this.ProfitAndLoss();

            setTimeout(() => {
                this.isLoading = false;
            }, 1000);
        },
    }, //end Methods

    //-----------------------------Autoload function-------------------\\

    created: function () {
        this.ProfitAndLoss();
    },
};
</script>

