<template>
    <div class="main-content sales-create-page">
        <breadcumb :page="$t('AddSale')" :folder="$t('ListSales')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <validation-observer ref="create_sale" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Sale">
                <b-row>
                    <b-col lg="12" md="12" sm="12">
                        <b-card>
                            <b-row>
                                <!-- date  -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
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
                                                v-model="sale.date"
                                            ></b-form-input>
                                            <b-form-invalid-feedback
                                                id="OrderTax-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>
                                <!-- Customer -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="Customer"
                                        :rules="{ required: true }"
                                        v-slot="{ valid, errors }"
                                    >
                                        <b-form-group
                                            :label="$t('Customer') + ' ' + '*'"
                                            style="width: 100%"
                                        >
                                            <v-select
                                                :dir="saleCustomerSelectDirection"
                                                :class="{
                                                    'is-invalid':
                                                        !!errors.length,
                                                }"
                                                style="width: 100%"
                                                :state="
                                                    errors[0]
                                                        ? false
                                                        : valid
                                                        ? true
                                                        : null
                                                "
                                                v-model="sale.client_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Customer')
                                                "
                                                :options="
                                                    clients.map((clients) => ({
                                                        label: formatCustomerOptionLabel(
                                                            clients
                                                        ),
                                                        value: clients.id,
                                                    }))
                                                "
                                            />
                                            <b-input-group-append
                                                style="
                                                    position: absolute;
                                                    inset-inline-end: 0;
                                                    top: 0;
                                                "
                                            >
                                                <b-button
                                                    variant="primary"
                                                    @click="New_Client()"
                                                >
                                                    <span>
                                                        <i
                                                            class="i-Add-User"
                                                        ></i>
                                                    </span>
                                                </b-button>
                                            </b-input-group-append>
                                            <b-form-invalid-feedback>{{
                                                errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- warehouse -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="warehouse"
                                        :rules="{ required: true }"
                                        v-slot="{ valid, errors }"
                                    >
                                        <b-form-group
                                            :label="$t('warehouse') + ' ' + '*'"
                                        >
                                            <v-select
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
                                                :disabled="details.length > 0"
                                                @input="Selected_Warehouse"
                                                v-model="sale.warehouse_id"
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
                                            />
                                            <b-form-invalid-feedback>{{
                                                errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Product -->
                                <b-col md="12" class="mb-5">
                                    <h6>{{ $t("ProductName") }}</h6>

                                    <div id="autocomplete" class="autocomplete">
                                        <input
                                            :placeholder="
                                                $t(
                                                    'Scan_Search_Product_by_Code_Name'
                                                )
                                            "
                                            @input="
                                                (e) =>
                                                    (search_input =
                                                        e.target.value)
                                            "
                                            @keyup="search(search_input)"
                                            @focus="handleFocus"
                                            @blur="handleBlur"
                                            ref="product_autocomplete"
                                            class="autocomplete-input"
                                        />
                                        <ul
                                            class="autocomplete-result-list"
                                            v-show="focused"
                                        >
                                            <li
                                                v-for="product_fil in product_filter"
                                                class="autocomplete-result"
                                                @mousedown="
                                                    SearchProduct(product_fil)
                                                "
                                            >
                                                {{
                                                    getResultValue(product_fil)
                                                }}
                                            </li>
                                        </ul>
                                    </div>
                                </b-col>

                                <!-- order products  -->
                                <b-col md="12" class="mb-4">
                                    <h5>{{ $t("order_products") }} *</h5>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="bg-gray-300">
                                                <tr>
                                                    <th scope="col">#</th>
                                                    <th scope="col">
                                                        {{ $t("ProductName") }}
                                                    </th>
                                                    <!-- <th scope="col">Expire Date</th> -->
                                                    <th scope="col">
                                                        {{
                                                            $t("Net_Unit_Price")
                                                        }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("CurrentStock") }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("Qty") }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("Discount") }}
                                                    </th>
                                                    <!-- <th scope="col">{{ $t('Tax') }}</th> -->
                                                    <th scope="col">
                                                        {{ $t("SelectUnit") }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("SubTotal") }}
                                                    </th>
                                                    <th
                                                        scope="col"
                                                        class="text-center"
                                                    >
                                                        <i
                                                            class="i-Close-Window text-25"
                                                        ></i>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-if="details.length <= 0">
                                                    <td colspan="9">
                                                        {{
                                                            $t(
                                                                "NodataAvailable"
                                                            )
                                                        }}
                                                    </td>
                                                </tr>
                                                <tr
                                                    v-for="(
                                                        detail, index
                                                    ) in details"
                                                >
                                                    <td>
                                                        {{ detail.detail_id }}
                                                    </td>
                                                    <td>
                                                        <span>{{
                                                            detail.code
                                                        }}</span>
                                                        <br />
                                                        <span
                                                            class="badge badge-success"
                                                            >{{
                                                                detail.name
                                                            }}</span
                                                        >
                                                    </td>
                                                    <td>
                                                        <fieldset
                                                            class="form-group"
                                                            id="__BVID__175"
                                                            style="width: 140px"
                                                        >
                                                            <div
                                                                tabindex="-1"
                                                                role="group"
                                                                class="bv-no-focus-ring"
                                                            >
                                                                <div
                                                                    role="group"
                                                                    class="input-group mb-1"
                                                                >
                                                                    <div
                                                                        class="input-group-prepend"
                                                                    >
                                                                        <button
                                                                            type="button"
                                                                            class="input-group-text bv-no-focus-ring"
                                                                            style="
                                                                                cursor: pointer;
                                                                                background-color: #00ff80;
                                                                                color: #ffffff;
                                                                                font-weight: 500;
                                                                            "
                                                                            @click="
                                                                                swapCurrency(
                                                                                    detail.currentIndex,
                                                                                    index
                                                                                )
                                                                            "
                                                                        >
                                                                            {{
                                                                                currencies[
                                                                                    detail
                                                                                        .currentIndex
                                                                                ]
                                                                                    .code
                                                                            }}
                                                                        </button>
                                                                    </div>
                                                                    <input
                                                                        class="form-control"
                                                                        v-model.number="
                                                                            detail.Net_price
                                                                        "
                                                                        @keyup="
                                                                            inputSale
                                                                        "
                                                                    />
                                                                </div>
                                                            </div>
                                                        </fieldset>
                                                    </td>

                                                    <!-- <b-input-group style="width:110px;margin-left: 5px;">
                                <input type="text" class="form-control" v-model="detail.Net_price" @keyup="inputSale">

                              </b-input-group> -->
                                                    <td>
                                                        <span
                                                            class="badge badge-outline-warning"
                                                            >{{ detail.stock }}
                                                            {{
                                                                detail.unitSale
                                                            }}</span
                                                        >
                                                    </td>
                                                    <td>
                                                        <div class="quantity">
                                                            <b-input-group>
                                                                <b-input-group-prepend>
                                                                    <span
                                                                        class="btn btn-primary btn-sm sales-qty-btn"
                                                                        @click="
                                                                            decrement(
                                                                                detail,
                                                                                detail.detail_id
                                                                            )
                                                                        "
                                                                        >-</span
                                                                    >
                                                                </b-input-group-prepend>
                                                                <input
                                                                    class="form-control"

                                                                    @keyup="
                                                                        Verified_Qty(
                                                                            detail,
                                                                            detail.detail_id
                                                                        )
                                                                    "
                                                                   
                                                                    
                                                                    v-model.number="
                                                                        detail.quantity
                                                                    "
                                                                />
                                                                <!-- :min="0.0"
                                                                    :max="
                                                                        detail.stock
                                                                    " -->
                                                                <b-input-group-append>
                                                                    <span
                                                                        class="btn btn-primary btn-sm sales-qty-btn"
                                                                        @click="
                                                                            increment(
                                                                                detail,
                                                                                detail.detail_id
                                                                            )
                                                                        "
                                                                        >+</span
                                                                    >
                                                                </b-input-group-append>
                                                            </b-input-group>
                                                        </div>
                                                    </td>

                                                    <td>
                                                        <!-- :state="getValidationState(validationContext)" -->
                                                        <!-- Discount -->
                                                        <!-- <b-col lg="4" md="4" sm="12" class="mb-3"> -->
                                                        <!-- <validation-provider name="Discount" :rules="{ regex: /^\d*\.?\d*$/ }"
                                v-slot="validationContext"> -->
                                                        <b-form-group
                                                            style="
                                                                display: flex;
                                                                align-items: center;
                                                                width: 140px;
                                                            "
                                                        >
                                                            <b-input-group
                                                                :append="
                                                                    getCurrencyCode(
                                                                        detail.currentIndex
                                                                    )
                                                                "
                                                            >
                                                                <b-form-input
                                                                    aria-describedby="Discount-feedback"
                                                                    label="Discount"
                                                                    v-model.number="
                                                                        detail.DiscountNet
                                                                    "
                                                                    @keyup="
                                                                        inputDiscount
                                                                    "
                                                                ></b-form-input>
                                                            </b-input-group>
                                                            <!-- <b-form-invalid-feedback id="Discount-feedback">{{ validationContext.errors[0] -->
                                                            <!-- }}</b-form-invalid-feedback> -->
                                                        </b-form-group>
                                                        <!-- </validation-provider> -->
                                                        <!-- </b-col> -->
                                                    </td>

                                                    <!-- <td style="display:flex; align-items: center;">

                            {{ getCurrencyCode(detail.currentIndex) }}


                            <b-input-group style="width:80px;margin-left: 5px;">
                              <input type="text" class="form-control" v-model.number="detail.DiscountNet"
                                @keyup="inputDiscount">

                            </b-input-group>

                          </td> -->
                                                    <!-- {{ formatNumber(detail.DiscountNet *
                            detail.quantity, 2) }}</td> -->
                                                    <!-- <td>{{ currencies[detail.currentIndex].code }} {{ formatNumber(detail.taxe * detail.quantity, 2) }}</td> -->
                                                    <td>
                                                        <!-- Unit Sale -->
                                                        <validation-provider
                                                            name="Unit Sale"
                                                            :rules="{
                                                                required: true,
                                                            }"
                                                            style="
                                                                z-index: 1000;
                                                            "
                                                            v-slot="{
                                                                valid,
                                                                errors,
                                                            }"
                                                        >
                                                            <b-form-group>
                                                                <v-select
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
                                                                    v-model="
                                                                        detail.sale_unit_id
                                                                    "
                                                                    :placeholder="
                                                                        $t(
                                                                            'Choose_Unit_Sale'
                                                                        )
                                                                    "
                                                                    :append-to-body="true"
                                                                    :calculate-position="positionUnitDropdown"
                                                                    :reduce="
                                                                        (
                                                                            label
                                                                        ) =>
                                                                            label.value
                                                                    "
                                                                    :options="
                                                                        detail.currentUnits.map(
                                                                            (
                                                                                units
                                                                            ) => ({
                                                                                label: units.unit_name,
                                                                                value: units.id,
                                                                            })
                                                                        )
                                                                    "
                                                                    @input="
                                                                        $event &&
                                                                            handleChange(
                                                                                detail.currentUnits,
                                                                                detail.detail_id,
                                                                                $event
                                                                            )
                                                                    "
                                                                >
                                                                </v-select>
                                                                <b-form-invalid-feedback
                                                                    >{{
                                                                        errors[0]
                                                                    }}</b-form-invalid-feedback
                                                                >
                                                            </b-form-group>
                                                        </validation-provider>
                                                        <!-- {{ $detail }} -->
                                                    </td>
                                                    <td>
                                                        {{
                                                            getCurrencyCode(
                                                                detail.currentIndex
                                                            )
                                                        }}
                                                        {{
                                                            detail.subtotal.toFixed(
                                                                2
                                                            )
                                                        }}
                                                    </td>
                                                    <td>
                                                        <!-- <i @click="Modal_Updat_Detail(detail)" class="i-Edit text-25 text-success"></i> -->
                                                        <i
                                                            @click="
                                                                delete_Product_Detail(
                                                                    detail.detail_id
                                                                )
                                                            "
                                                            class="i-Close-Window text-25 text-danger"
                                                        ></i>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </b-col>

                                <div class="offset-md-9 col-md-3 mt-4">
                                    <table class="table table-striped table-sm">
                                        <tbody>
                                            <tr>
                                                <td class="bold">
                                                    {{ $t("OrderTax") }}
                                                </td>
                                                <td>
                                                    <span
                                                        >{{
                                                            currencies[
                                                                totalCurrencyId
                                                            ]?.code
                                                        }}
                                                        {{
                                                            sale.TaxNet.toFixed(
                                                                2
                                                            )
                                                        }}
                                                        ({{
                                                            formatNumber(
                                                                sale.tax_rate,
                                                                2
                                                            )
                                                        }}
                                                        %)</span
                                                    >
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="bold">
                                                    {{ $t("Discount") }}
                                                </td>
                                                <td>
                                                    {{
                                                        currencies[
                                                            totalCurrencyId
                                                        ]?.code
                                                    }}
                                                    {{
                                                        Number(
                                                            sale.discount || 0
                                                        ).toFixed(2)
                                                    }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="bold">
                                                    {{ $t("Shipping") }}
                                                </td>
                                                <td>
                                                    {{
                                                        currencies[
                                                            totalCurrencyId
                                                        ]?.code
                                                    }}
                                                    {{
                                                        Number(
                                                            sale.shipping || 0
                                                        ).toFixed(2)
                                                    }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <span
                                                        class="font-weight-bold"
                                                        >{{ $t("Total") }}</span
                                                    >
                                                </td>
                                                <td>
                                                    <span
                                                        class="font-weight-bold"
                                                        style="
                                                            display: flex;
                                                            align-items: center;
                                                            gap: 0.5em;
                                                        "
                                                    >
                                                        <button
                                                            type="button"
                                                            class="input-group-text bv-no-focus-ring"
                                                            @click="
                                                                changeTheGeneralCurrency(
                                                                    totalCurrencyId
                                                                )
                                                            "
                                                            style="
                                                                cursor: pointer;
                                                                background-color: #00ff80;
                                                                color: #ffffff;
                                                                font-weight: 500;
                                                            "
                                                        >
                                                            {{
                                                                currencies[
                                                                    totalCurrencyId
                                                                ]?.code
                                                            }}
                                                            <!-- @click="swapCurrency(detail.currentIndex, index)"> -->

                                                            <!-- {{ currencies[totalCurrencyId] }} -->
                                                        </button>

                                                        {{
                                                            GrandTotal.toFixed(
                                                                2
                                                            )
                                                        }}
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Order Tax  -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="Order Tax"
                                        :rules="{ regex: /^\d*\.?\d*$/ }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group :label="$t('OrderTax')">
                                            <b-input-group append="%">
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="OrderTax-feedback"
                                                    label="Order Tax"
                                                    v-model.number="
                                                        sale.tax_rate
                                                    "
                                                    @keyup="keyup_OrderTax()"
                                                ></b-form-input>
                                            </b-input-group>
                                            <b-form-invalid-feedback
                                                id="OrderTax-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Discount -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="Discount"
                                        :rules="{ regex: /^\d*\.?\d*$/ }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group :label="$t('Discount')">
                                            <b-input-group
                                                :append="
                                                    currencies[totalCurrencyId]
                                                        ?.code
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Discount-feedback"
                                                    label="Discount"
                                                    v-model.number="
                                                        sale.discount
                                                    "
                                                    @keyup="keyup_Discount()"
                                                ></b-form-input>
                                            </b-input-group>
                                            <b-form-invalid-feedback
                                                id="Discount-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Shipping  -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="Shipping"
                                        :rules="{ regex: /^\d*\.?\d*$/ }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group :label="$t('Shipping')">
                                            <b-input-group
                                                :append="
                                                    currencies[totalCurrencyId]
                                                        ?.code
                                                "
                                            >
                                                <b-form-input
                                                    :state="
                                                        getValidationState(
                                                            validationContext
                                                        )
                                                    "
                                                    aria-describedby="Shipping-feedback"
                                                    label="Shipping"
                                                    v-model.number="
                                                        sale.shipping
                                                    "
                                                    @keyup="keyup_Shipping()"
                                                ></b-form-input>
                                            </b-input-group>

                                            <b-form-invalid-feedback
                                                id="Shipping-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Status  -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        name="Status"
                                        :rules="{ required: true }"
                                        v-slot="{ valid, errors }"
                                    >
                                        <b-form-group
                                            :label="$t('Status') + ' ' + '*'"
                                        >
                                            <v-select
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
                                                v-model="sale.statut"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Status')
                                                "
                                                :options="[
                                                    {
                                                        label: 'completed',
                                                        value: 'completed',
                                                    },
                                                    {
                                                        label: 'Pending',
                                                        value: 'pending',
                                                    },
                                                    {
                                                        label: 'ordered',
                                                        value: 'ordered',
                                                    },
                                                ]"
                                            ></v-select>
                                            <b-form-invalid-feedback>{{
                                                errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- PaymentStatus  -->
                                <b-col md="4">
                                    <validation-provider name="PaymentStatus">
                                        <b-form-group
                                            :label="$t('PaymentStatus')"
                                        >
                                            <v-select
                                                @input="Selected_PaymentStatus"
                                                :reduce="(label) => label.value"
                                                v-model="payment.status"
                                                :placeholder="
                                                    $t('Choose_Status')
                                                "
                                                :options="[
                                                    {
                                                        label: 'Paid',
                                                        value: 'paid',
                                                    },
                                                    {
                                                        label: 'partial',
                                                        value: 'partial',
                                                    },
                                                    {
                                                        label: 'Pending',
                                                        value: 'pending',
                                                    },
                                                ]"
                                            ></v-select>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Payment choice -->
                                <!-- <b-col md="4" v-if="payment.status != 'pending'">
                  <validation-provider name="Payment choice" :rules="{ required: true }" v-slot="{ valid, errors }">
                    <b-form-group :label="$t('Paymentchoice') + ' ' + '*'">
                      <v-select :class="{ 'is-invalid': !!errors.length }"
                        :state="errors[0] ? false : (valid ? true : null)" :reduce="label => label.value"
                        @input="SelectPayment" v-model="payment.Reglement" :placeholder="$t('PleaseSelect')"
                        :options="[
                          { label: 'Cash', value: 'Cash' },
                          { label: 'credit card', value: 'credit card' },
                          { label: 'TPE', value: 'tpe' },
                          { label: 'cheque', value: 'cheque' },
                          { label: 'Western Union', value: 'Western Union' },
                          { label: 'bank transfer', value: 'bank transfer' },
                          { label: 'other', value: 'other' },
                        ]"></v-select>
                      <b-form-invalid-feedback>{{ errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col> -->

                                <!-- Payment choice -->
                                <b-col  md="4" v-if="payment.status != 'pending'">
                                    <validation-provider
                                        name="Payment choice"
                                        :rules="{
                                            required: !EditPaiementMode
                                                ? true
                                                : false,
                                        }"
                                        v-slot="{ valid, errors }"
                                    >
                                        <b-form-group
                                            :label="
                                                $t('Paymentchoice') +
                                                ' ( ' +
                                                (moneyAccount?.amount ?? 0) +
                                                ' )'
                                            "
                                        >
                                            <v-select
                                                :class="{
                                                    'is-invalid':
                                                        !!errors.length,
                                                }"
                                                :disabled="
                                                    EditPaiementMode
                                                        ? true
                                                        : false
                                                "
                                                :state="
                                                    errors[0]
                                                        ? false
                                                        : valid
                                                        ? true
                                                        : null
                                                "
                                                @input="SelectPayment"
                                                v-model="payment.account_id"
                                                :options="
                                                    moneyAccounts.map(
                                                        (account) => ({
                                                            label: account.name,
                                                            value: account.id,
                                                        })
                                                    )
                                                "
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('PleaseSelect')
                                                "
                                            ></v-select>

                                            <b-form-invalid-feedback>{{
                                                errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                    <!-- :options="[
                                  { label: 'Cash', value: 'Cash' },
                                  {
                                      label: 'credit card',
                                      value: 'credit card',
                                  },
                                  { label: 'TPE', value: 'tpe' },
                                  {
                                      label: 'cheque',
                                      value: 'cheque',
                                  },
                                  {
                                      label: 'Western Union',
                                      value: 'Western Union',
                                  },
                                  {
                                      label: 'bank transfer',
                                      value: 'bank transfer',
                                  },
                                  { label: 'other', value: 'other' },
                              ]" -->
                                </b-col>

                                <!-- Received  Amount  -->
                                <b-col
                                    md="4"
                                    v-if="payment.status != 'pending'"
                                >
                                    <validation-provider
                                        name="Received Amount"
                                        :rules="{
                                            required: true,
                                            regex: /^\d*\.?\d*$/,
                                        }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="
                                                $t('Received_Amount') +
                                                ' ' +
                                                '*'
                                            "
                                        >
                                        <b-input-group  :append="currencies[totalCurrencyId]
                                                        ?.code">

                                            <b-form-input
                                                @keyup="
                                                    Verified_Received_Amount(
                                                        payment.received_amount
                                                    )
                                                "
                                                label="Received_Amount"
                                                :placeholder="
                                                    $t('Received_Amount')
                                                "
                                                v-model.number="
                                                    payment.received_amount
                                                "
                                                :state="
                                                    getValidationState(
                                                        validationContext
                                                    )
                                                "
                                                aria-describedby="Received_Amount-feedback"
                                            ></b-form-input>
                                        </b-input-group>
                                            <b-form-invalid-feedback
                                                id="Received_Amount-feedback"
                                                >{{
                                                    validationContext.errors[0]
                                                }}</b-form-invalid-feedback
                                            >
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- Amount  -->
                                <b-col
                                    md="4"
                                    v-if="payment.status != 'pending'"
                                >
                                    <validation-provider
                                        name="Amount"
                                        :rules="{
                                            required: true,
                                            regex: /^\d*\.?\d*$/,
                                        }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="
                                                $t('Paying_Amount') + ' ' + '*'
                                            "
                                        >
                                        <b-input-group  :append="currencies[totalCurrencyId]
                                                        ?.code">
                                            <b-form-input
                                                :disabled="
                                                    payment.status == 'paid'
                                                "
                                                label="Amount"
                                                :placeholder="
                                                    $t('Paying_Amount')
                                                "
                                                v-model.number="payment.amount"
                                                @keyup="
                                                    Verified_paidAmount(
                                                        payment.amount
                                                    )
                                                "
                                                :state="
                                                    getValidationState(
                                                        validationContext
                                                    )
                                                "
                                                aria-describedby="Amount-feedback"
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

                                <!-- change  Amount  -->
                                <b-col
                                    md="4"
                                    v-if="payment.status != 'pending'"
                                >
                                    <label>{{ $t("Change") }} :</label>
                                    <p class="change_amount">
                                        {{
                                            parseFloat(
                                                payment.received_amount -
                                                    payment.amount
                                            ).toFixed(2)
                                        }}
                                    </p>
                                </b-col>

                               

                                    <b-col lg="4" md="12" sm="12" v-if="payment.status != 'pending'  && payment.received_amount >
                                                    payment.amount">
                                        <!-- @keyup="
                                              Exchange_amount(
                                                  facture.Exchange_amount
                                              )
                                          " -->
                                          
                                          <b-form-group :label="$t('Exchange_amount')">
                                            <b-input-group :append="exchangeMoneyAccount?.code || ''">
                                                <b-form-input
                                                    label="Exchange_amount"
                                                    :placeholder="$t('Exchange_amount')"
                                                    v-model.number="fromCurrencyAmmount"
                                                    aria-describedby="Received_Amount-feedback"
                                                    ></b-form-input>
                                                </b-input-group>
                                                <!-- @input="exchangeCurrency" -->
                                        </b-form-group>
                                    </b-col>
            
                                    <!--Exchanged amount  -->
                                    <!-- <b-col lg="4" md="12" sm="12" v-if="payment.status != 'pending'">
                                        <label>{{ $t("Exchanged_Amount") }} :</label>
                                        <p class="change_amount">
                                            {{ parseFloat(toCurrencyAmmount).toFixed(2) }}
            
                                            {{ currencies[totalCurrencyId]
                                                                    ?.code }}
                                        </p>
                                    </b-col> -->
            
                                    <b-col md="4" v-if="payment.status != 'pending'  && payment.received_amount >
                                                    payment.amount ">
                                    
                                        <validation-provider
                                            name="Payment choice"
                                            :rules="{
                                                required: exchangeMoneyAccount?.amount>0 ? true : false,
                                            }"
                                            v-slot="{ valid, errors }"
                                        >
                                            <b-form-group
                                                :label="
                                                    $t('Paymentchoice') +
                                                    ' ( ' +
                                                    (exchangeMoneyAccount?.amount ?? 0) +
                                                    ' )'
                                                "
                                            >
                                                <!-- :disabled= "payment.received_amount >
                                                    payment.montant" -->
                                                <v-select
                                                    :class="{
                                                        'is-invalid': !!errors.length,
                                                    }"
                                                    :disabled="
                                                        EditPaiementMode ? true : false   
                                                    "
                                                    :state="
                                                        errors[0]
                                                            ? false
                                                            : valid
                                                            ? true
                                                            : null
                                                    "
                                                    @input="SelectPaymentExchange"
                                                    v-model="payment.exchangeMoneyAccount_id"
                                                    :options="
                                                        exchangeMoneyAccounts.map((account) => ({
                                                            label: account.name,
                                                            value: account.id,
                                                        }))
                                                        "
                                                    :reduce="(label) => label.value"
                                                    :placeholder="$t('PleaseSelect')"
                                                    ></v-select>
            
                                                <b-form-invalid-feedback>{{
                                                    errors[0]
                                                }}</b-form-invalid-feedback>
                                            </b-form-group>
                                        </validation-provider>
                                        <!-- :options="[
                                              { label: 'Cash', value: 'Cash' },
                                              {
                                                  label: 'credit card',
                                                  value: 'credit card',
                                              },
                                              { label: 'TPE', value: 'tpe' },
                                              {
                                                  label: 'cheque',
                                                  value: 'cheque',
                                              },
                                              {
                                                  label: 'Western Union',
                                                  value: 'Western Union',
                                              },
                                              {
                                                  label: 'bank transfer',
                                                  value: 'bank transfer',
                                              },
                                              { label: 'other', value: 'other' },
                                          ]" -->
                                  
                                    </b-col>
                              
                                <!-- Exchange  Amount  -->




                                <b-col
                                    md="12"
                                    class="mt-3"
                                    v-if="
                                        payment.status != 'pending' &&
                                        payment.Reglement == 'credit card'
                                    "
                                >
                                    <form id="payment-form">
                                        <label
                                            for="card-element"
                                            class="leading-7 text-sm text-gray-600"
                                            >{{ $t("Credit_Card_Info") }}</label
                                        >
                                        <div id="card-element">
                                            <!-- Elements will create input elements here -->
                                        </div>
                                        <!-- We'll put the error messages in this element -->
                                        <div
                                            id="card-errors"
                                            role="alert"
                                        ></div>
                                    </form>
                                </b-col>

    <!-- custom bill number  -->
    <b-col lg="4" md="4" sm="12" class="mb-3">
                                   
                                        <b-form-group :label="$t('CustomBillNumber')">
                                            <b-input-group>
                                                <b-form-input
                                                 
                                                    aria-describedby="CustomBillNumber-feedback"
                                                    label="CustomBillNumber"
                                                    v-model="
                                                        sale.customeBillNumber
                                                    "
                                                ></b-form-input>
                                            </b-input-group>
                                           
                                        </b-form-group>
                                   
                                </b-col>


                                <b-col md="12" class="mt-3">
                                    <b-form-group :label="$t('Note')">
                                        <textarea
                                            v-model="sale.notes"
                                            rows="4"
                                            class="form-control"
                                            :placeholder="$t('Afewwords')"
                                        ></textarea>
                                    </b-form-group>
                                </b-col>

                                <b-col md="12">
                                    <b-form-group>
                                        <b-button
                                            variant="primary"
                                            :disabled="paymentProcessing"
                                            @click="Submit_Sale"
                                            >{{ $t("submit") }}</b-button
                                        >
                                        <div
                                            v-once
                                            class="typo__p"
                                            v-if="paymentProcessing"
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

        <!-- Modal Update detail Product -->
        <validation-observer ref="Update_Detail">
            <b-modal
                hide-footer
                size="lg"
                id="form_Update_Detail"
                :title="detail.name"
                @shown="resetSaleDetailValidation"
            >
                <b-form @submit.prevent="submit_Update_Detail">
                    <b-row>
                        <!-- Unit Price -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Product Price"
                                :rules="{
                                    required: true,
                                    regex: /^\d*\.?\d*$/,
                                }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('ProductPrice') + ' ' + '*'"
                                    id="Price-input"
                                >
                                    <b-form-input
                                        label="Product Price"
                                        v-model="detail.Unit_price"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="Price-feedback"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="Price-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Tax Method -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Tax Method"
                                :rules="{ required: true }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group
                                    :label="$t('TaxMethod') + ' ' + '*'"
                                >
                                    <v-select
                                        :class="{
                                            'is-invalid': !!errors.length,
                                        }"
                                        :state="
                                            errors[0]
                                                ? false
                                                : valid
                                                ? true
                                                : null
                                        "
                                        v-model="detail.tax_method"
                                        :reduce="(label) => label.value"
                                        :placeholder="$t('Choose_Method')"
                                        :options="[
                                            { label: 'Exclusive', value: '1' },
                                            { label: 'Inclusive', value: '2' },
                                        ]"
                                    ></v-select>
                                    <b-form-invalid-feedback>{{
                                        errors[0]
                                    }}</b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Tax Rate -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Order Tax"
                                :rules="{
                                    required: true,
                                    regex: /^\d*\.?\d*$/,
                                }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('OrderTax') + ' ' + '*'"
                                >
                                    <b-input-group append="%">
                                        <b-form-input
                                            label="Order Tax"
                                            v-model="detail.tax_percent"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="OrderTax-feedback"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="OrderTax-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Discount Method -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Discount Method"
                                :rules="{ required: true }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group
                                    :label="$t('Discount_Method') + ' ' + '*'"
                                >
                                    <v-select
                                        v-model="detail.discount_Method"
                                        :reduce="(label) => label.value"
                                        :placeholder="$t('Choose_Method')"
                                        :class="{
                                            'is-invalid': !!errors.length,
                                        }"
                                        :state="
                                            errors[0]
                                                ? false
                                                : valid
                                                ? true
                                                : null
                                        "
                                        :options="[
                                            { label: 'Percent %', value: '1' },
                                            { label: 'Fixed', value: '2' },
                                        ]"
                                    ></v-select>
                                    <b-form-invalid-feedback>{{
                                        errors[0]
                                    }}</b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Discount Rate -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Discount Rate"
                                :rules="{
                                    required: true,
                                    regex: /^\d*\.?\d*$/,
                                }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('Discount') + ' ' + '*'"
                                >
                                    <b-form-input
                                        label="Discount"
                                        v-model.number="detail.discount"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="Discount-feedback"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="Discount-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Unit Sale -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Unit Sale"
                                :rules="{ required: true }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group
                                    :label="$t('UnitSale') + ' ' + '*'"
                                >
                                    <v-select
                                        :class="{
                                            'is-invalid': !!errors.length,
                                        }"
                                        :state="
                                            errors[0]
                                                ? false
                                                : valid
                                                ? true
                                                : null
                                        "
                                        v-model="detail.sale_unit_id"
                                        :placeholder="$t('Choose_Unit_Sale')"
                                        :reduce="(label) => label.value"
                                        :options="
                                            units.map((units) => ({
                                                label: units.name,
                                                value: units.id,
                                            }))
                                        "
                                    />
                                    <b-form-invalid-feedback>{{
                                        errors[0]
                                    }}</b-form-invalid-feedback>
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Imei or serial numbers -->
                        <b-col lg="12" md="12" sm="12" v-show="detail.is_imei">
                            <b-form-group
                                :label="$t('Add_product_IMEI_Serial_number')"
                            >
                                <b-form-input
                                    label="Add_product_IMEI_Serial_number"
                                    v-model="detail.imei_number"
                                    :placeholder="
                                        $t('Add_product_IMEI_Serial_number')
                                    "
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <b-col md="12">
                            <b-form-group>
                                <b-button
                                    variant="primary"
                                    type="submit"
                                    :disabled="Submit_Processing_detail"
                                    >{{ $t("submit") }}</b-button
                                >
                                <div
                                    v-once
                                    class="typo__p"
                                    v-if="Submit_Processing_detail"
                                >
                                    <div
                                        class="spinner sm spinner-primary mt-3"
                                    ></div>
                                </div>
                            </b-form-group>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>

        <validation-observer ref="Create_Customer">
            <b-modal hide-footer size="lg" id="New_Customer" :title="$t('Add')">
                <b-form @submit.prevent="Submit_Customer">
                    <b-row>
                        <!-- Customer Name -->
                        <b-col md="6" sm="12">
                            <validation-provider
                                ref="customerNameProvider"
                                :value="client.name"
                                name="Name Customer"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('CustomerName') + ' ' + '*'"
                                >
                                    <b-form-input
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="name-feedback"
                                        label="name"
                                        v-model="client.name"
                                        :placeholder="$t('CustomerName')"
                                        @input="validationContext.validate"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="name-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- Customer Email -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Email')">
                                <b-form-input
                                    label="email"
                                    v-model="client.email"
                                    :placeholder="$t('Email')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Customer Phone -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Phone')">
                                <b-form-input
                                    label="Phone"
                                    v-model="client.phone"
                                    :placeholder="$t('Phone')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Customer Country -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Country')">
                                <b-form-input
                                    label="Country"
                                    v-model="client.country"
                                    :placeholder="$t('Country')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Customer City -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('City')">
                                <b-form-input
                                    label="City"
                                    v-model="client.city"
                                    :placeholder="$t('City')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Customer Tax Number -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Tax_Number')">
                                <b-form-input
                                    label="Tax Number"
                                    v-model="client.tax_number"
                                    :placeholder="$t('Tax_Number')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Customer Adress -->
                        <b-col md="12" sm="12">
                            <b-form-group :label="$t('Adress')">
                                <textarea
                                    label="Adress"
                                    class="form-control"
                                    rows="4"
                                    v-model="client.adresse"
                                    :placeholder="$t('Adress')"
                                ></textarea>
                            </b-form-group>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button variant="primary" type="submit">{{
                                $t("submit")
                            }}</b-button>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>
    </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";
import NProgress from "nprogress";
import { loadStripe } from "@stripe/stripe-js";
import { getDocumentDirection } from "../../../../utils/language-direction";

export default {
    metaInfo: {
        title: "Create Sale",
    },
    data() {
        return {
            focused: false,
            currencies: [],
            checkingData: [],
            timer: null,
            search_input: "",
            product_filter: [],
            stripe_key: "",
            stripe: {},
            cardElement: {},
            paymentProcessing: false,
            Submit_Processing_detail: false,
            isLoading: true,
            warehouses: [],
            clients: [],
            client: {},
            products: [],
            exchangeMoneyAccounts: [],
            exchangeMoneyAccount: {},
            details: [],
            detail: {},
            moneyAccounts: [],
            moneyAccount: {},
            sales: [],
            payment: {
                status: "pending",
                Reglement: "Cash",
                amount: "",
                received_amount: "",
                account_id: "",

            },
            sale: {
                id: "",
                date: new Date().toISOString().slice(0, 10),
                statut: "completed",
                notes: "",
                client_id: "",
                warehouse_id: "",
                tax_rate: 0,
                TaxNet: 0,
                customeBillNumber:"",
                shipping: 0,
                discount: 0,
            },
            timer: null,
            total: 0,
            GrandTotal: 0,
            fromCurrencyAmmount: 0,
            toCurrencyAmmount: 0,
            totalCurrencyId: 0,
            generalCurrencyId: 1,
            units: [],
            product: {
                id: "",
                code: "",
                stock: "",
                quantity: 1,
                discount: "",
                DiscountNet: "",
                discount_Method: "",
                name: "",
                sale_unit_id: "",
                fix_stock: "",
                fix_price: "",
                unitSale: "",
                Net_price: "",
                Unit_price: "",
                currentIndex: "",
                Total_price: "",
                subtotal: "",
                currentUnits: [],
                product_id: "",
                detail_id: "",
                taxe: "",
                tax_percent: "",
                tax_method: "",
                product_variant_id: "",
                currency_id: 1,
                is_imei: "",
                imei_number: "",
            },
            client: {
                id: "",
                name: "",
                code: "",
                email: "",
                phone: "",
                country: "",
                tax_number: "",
                city: "",
                adresse: "",
            },
        };
    },

    computed: {
        ...mapGetters(["currentUser"]),
        saleCustomerSelectDirection() {
            const locale =
                this.$i18n && this.$i18n.locale ? this.$i18n.locale : "en";
            return getDocumentDirection(locale);
        },
    },

    methods: {
        formatCustomerOptionLabel(client) {
            if (!client) {
                return "";
            }

            return client.phone
                ? `${client.name} (${client.phone})`
                : client.name;
        },

        exchangeCurrency() {
            
            let account= this.moneyAccounts.filter(account => account.currency_id==this.currencies[this.totalCurrencyId].id);
            // console.log(this.moneyAccount.rate, this.facture.account_id , this.facture , this.moneyAccounts)
            this.toCurrencyAmmount = ( this.fromCurrencyAmmount / this.moneyAccount.rate) * account[0].rate;
            this.payment.montant = this.toCurrencyAmmount;

            // console.log(
            //     account
            //     // console.log(this.moneyAccount.rate, this.fromCurrencyAmmount, this.toCurrencyAmmount)
            //     // ( this.fromCurrencyAmmount / this.moneyAccount.rate) * this.moneyAccounts[this.facture.account_id].rate
            //     // this.moneyAccounts[this.facture.account_id]

            // )
        },

        SelectPaymentExchange(index){
            this.exchangeMoneyAccount =
                this.exchangeMoneyAccounts[
                    this.exchangeMoneyAccounts.findIndex((i) => i.id === index)
                ];

                this.fromCurrencyAmmount = (this.exchangeMoneyAccount.rate * (this.payment.received_amount - this.payment.amount))/ this.moneyAccount.rate

        },
      SelectPayment(index) {

            this.moneyAccount =
                this.moneyAccounts[
                    this.moneyAccounts.findIndex((i) => i.id === index)
                ];

                console.log(this.moneyAccount)

        },

        inputDiscount() {
            // console.log(this.details[index].subtotal, this.details[index].discount,this.details[index].quantity)
            // this.details[index].subtotal = this.details[index].subtotal - (this.details[index].DiscountNet * this.details[index].quantity);
            this.Calcul_Total();
        },

        changeTheGeneralCurrency(previousCurrencyId) {
            if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
                return;
            }
            const nextIndex =
                (this.totalCurrencyId + 1) % this.currencies.length;
            const previousRate = this.getCurrencyRate(previousCurrencyId);
            const nextRate = this.getCurrencyRate(nextIndex);
            this.totalCurrencyId = nextIndex;
            this.sale.discount =
                (this.sale.discount / previousRate) * nextRate;
            this.sale.TaxNet =
                (this.sale.TaxNet / previousRate) * nextRate;
            this.sale.shipping =
                (this.sale.shipping / previousRate) * nextRate;

            const nextCurrency = this.getCurrencyByIndex(this.totalCurrencyId);
            if (nextCurrency && nextCurrency.id !== undefined) {
                this.generalCurrencyId = nextCurrency.id;
            }
            this.Calcul_Total();
            if (this.payment.status == "paid") {
                console.log(this.payment)
                var payment_amount = this.GrandTotal.toFixed(2);
                this.payment.amount = this.formatNumber(payment_amount, 2);
                this.payment.received_amount = this.formatNumber(
                    payment_amount,
                    2
                );
            }
            // console.log(this.payment.status)
            // this.Selected_PaymentStatus()
        },

        swapCurrency(previousCurrencyId, i) {
            if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
                return;
            }
            const currentIndex = Number.isInteger(this.details[i].currentIndex)
                ? this.details[i].currentIndex
                : parseInt(this.details[i].currentIndex, 10);
            const safeCurrentIndex = Number.isNaN(currentIndex)
                ? 0
                : currentIndex;
            const nextIndex =
                (safeCurrentIndex + 1) % this.currencies.length;
            this.details[i].currentIndex = nextIndex;
            // console.log(this.currencies[this.details[i].currentIndex]);

            const nextCurrency = this.getCurrencyByIndex(nextIndex);
            if (nextCurrency && nextCurrency.id !== undefined) {
                this.details[i].currency_id = nextCurrency.id;
            }

            this.details[i].Net_price =
                (this.details[i].Net_price /
                    this.getCurrencyRate(previousCurrencyId)) *
                this.getCurrencyRate(nextIndex);

            this.Update_Detail();
        },

        inputSale() {
            this.Update_Detail();
        },
        handleChange(units, detailId, selectedUnitId) {
            if (selectedUnitId == null) {
                return;
            }
            let selectedUnit = units.find((unit) => unit.id == selectedUnitId);

            this.decheckingData = this.details.map((singleDetail) => {
                if (singleDetail.detail_id == detailId) {
                    for (let i = 0; i < this.details.length; i++) {
                        if (this.details[i].detail_id == detailId) {
                            this.details[i].Net_price =
                                this.details[i].fix_price /
                                parseInt(selectedUnit.operator_value);

                            this.Update_Detail();
                        }
                    }
                }

                // Net_price
                // :
                // 15
                // Unit_price
                // :
                // 15

                // fix_price
                // :
                // 120
                // fix_stock
                // :
                // 100

                // subtotal
                // :
                // 15
            });

            // Do something with selectedUnit
            // console.log(units,productId,selectedUnitId);
        },

        async loadStripe_payment() {
            this.stripe = await loadStripe(`${this.stripe_key}`);
            const elements = this.stripe.elements();

            this.cardElement = elements.create("card", {
                classes: {
                    base: "bg-gray-100 rounded border border-gray-300 focus:border-indigo-500 text-base outline-none text-gray-700 p-3 leading-8 transition-colors duration-200 ease-in-out",
                },
            });

            this.cardElement.mount("#card-element");
        },

        handleFocus() {
            this.focused = true;
        },

        handleBlur() {
            this.focused = false;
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

        normalizeCreateSaleFormValues() {
            this.sale.client_id = this.normalizeSelectValue(this.sale.client_id);
            this.sale.warehouse_id = this.normalizeSelectValue(
                this.sale.warehouse_id
            );
            this.sale.statut = this.normalizeSelectValue(this.sale.statut);
            this.payment.status = this.normalizeSelectValue(
                this.payment.status
            );
            this.payment.Reglement = this.normalizeSelectValue(
                this.payment.Reglement
            );
            this.payment.account_id = this.normalizeSelectValue(
                this.payment.account_id
            );
            this.payment.exchangeMoneyAccount_id = this.normalizeSelectValue(
                this.payment.exchangeMoneyAccount_id
            );

            this.details = this.details.map((detail) => ({
                ...detail,
                sale_unit_id: this.normalizeSelectValue(detail.sale_unit_id),
            }));
        },

        normalizeSearchText(value) {
            if (value === null || value === undefined) {
                return "";
            }

            return String(value).toLowerCase();
        },

        //---------------------- Event Select Payment Method ------------------------------\\

        // SelectPayment(value) {
        //     if (value == "credit card") {
        //         setTimeout(() => {
        //             this.loadStripe_payment();
        //         }, 500);
        //     }
        // },

        //---------------------- Event Select Payment Status ------------------------------\\

        Selected_PaymentStatus(value) {
            if (value == "paid") {
                console.log(this.payment, value);
                var payment_amount = this.GrandTotal.toFixed(2);
                this.payment.amount = this.formatNumber(payment_amount, 2);
                this.payment.received_amount = this.formatNumber(
                    payment_amount,
                    2
                );
            } else {
                this.payment.amount = 0;
                this.payment.received_amount = 0;
            }
        },

        //---------- keyup paid Amount

        Verified_paidAmount() {
            if (isNaN(this.payment.amount)) {
                this.payment.amount = 0;
            } else if (this.payment.amount > this.payment.received_amount) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Received_amount"),
                    this.$t("Warning")
                );
                this.payment.amount = 0;
            } else if (this.payment.amount > this.GrandTotal) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Grand_Total"),
                    this.$t("Warning")
                );
                this.payment.amount = 0;
            }

            if(this.payment.received_amount == this.payment.amount){
                this.fromCurrencyAmmount=0;
                this.payment.exchangeMoneyAccount_id="";
                this.exchangeMoneyAccount ={};
            }
        },

        //---------- keyup Received Amount

        Verified_Received_Amount() {
            if (isNaN(this.payment.received_amount)) {
                this.payment.received_amount = 0;
            }

            if(this.payment.received_amount == this.payment.amount){
                this.fromCurrencyAmmount=0;
                this.payment.exchangeMoneyAccount_id="";
                this.exchangeMoneyAccount ={};
            }
        },

        //--- Submit Validate Create Sale
        Submit_Sale() {
            this.normalizeCreateSaleFormValues();

            if (
                this.$refs.create_sale &&
                typeof this.$refs.create_sale.reset === "function"
            ) {
                this.$refs.create_sale.reset();
            }

            if (
                this.isEmptyValue(this.sale.date) ||
                this.isEmptyValue(this.sale.client_id) ||
                this.isEmptyValue(this.sale.warehouse_id) ||
                this.isEmptyValue(this.sale.statut)
            ) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (
                this.details.some((detail) =>
                    this.isEmptyValue(detail.sale_unit_id)
                )
            ) {
                this.makeToast(
                    "warning",
                    this.$t("Choose_Unit_Sale"),
                    this.$t("Warning")
                );
                return;
            }

            if (
                this.payment.status !== "pending" &&
                this.isEmptyValue(this.payment.account_id)
            ) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            const paymentAmount = Number(this.payment.amount || 0);
            const receivedAmount = Number(this.payment.received_amount || 0);
            const grandTotal = Number(this.GrandTotal || 0);

            if (paymentAmount > receivedAmount) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Received_amount"),
                    this.$t("Warning")
                );
                this.payment.received_amount = 0;
            } else if (paymentAmount > grandTotal) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Grand_Total"),
                    this.$t("Warning")
                );
                this.payment.amount = 0;
            } else {
                this.Create_Sale();
            }
        },
        //---Submit Validation Update Detail
        submit_Update_Detail() {
            if (this.hasSaleDetailValues()) {
                this.Update_Detail();
                return;
            }

            this.$refs.Update_Detail.validate().then((success) => {
                if (!success) {
                    return;
                } else {
                    this.Update_Detail();
                }
            });
        },
        //---Validate State Fields
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        hasSaleDetailValues() {
            return (
                this.detail.Unit_price !== "" &&
                this.detail.Unit_price !== null &&
                this.detail.Unit_price !== undefined &&
                this.detail.tax_method !== "" &&
                this.detail.tax_method !== null &&
                this.detail.tax_method !== undefined &&
                this.detail.tax_percent !== "" &&
                this.detail.tax_percent !== null &&
                this.detail.tax_percent !== undefined &&
                this.detail.discount_Method !== "" &&
                this.detail.discount_Method !== null &&
                this.detail.discount_Method !== undefined &&
                this.detail.discount !== "" &&
                this.detail.discount !== null &&
                this.detail.discount !== undefined &&
                this.detail.sale_unit_id !== "" &&
                this.detail.sale_unit_id !== null &&
                this.detail.sale_unit_id !== undefined
            );
        },

        resetSaleDetailValidation() {
            if (this.$refs.Update_Detail) {
                this.$refs.Update_Detail.reset();
            }
        },

        //---------------------- get_units ------------------------------\\
        get_units(value) {
            axios
                .get("get_units?id=" + value)
                .then(({ data }) => (this.units = data));
        },

        //------ Show Modal Update Detail Product

        Modal_Updat_Detail(detail) {
            NProgress.start();
            NProgress.set(0.1);
            this.detail = {
                ...this.detail,
                detail_id: detail.detail_id,
                sale_unit_id: detail.sale_unit_id,
                name: detail.name,
                Unit_price: detail.Unit_price,
                fix_price: detail.fix_price,
                fix_stock: detail.fix_stock,
                stock: detail.stock,
                tax_method: detail.tax_method,
                discount_Method: detail.discount_Method,
                discount: detail.discount,
                quantity: detail.quantity,
                tax_percent: detail.tax_percent,
                is_imei: detail.is_imei,
                imei_number: detail.imei_number,
            };
            this.get_units(detail.product_id);

            setTimeout(() => {
                NProgress.done();
                this.$bvModal.show("form_Update_Detail");
            }, 1000);
        },

        //------ Submit Update Detail Product

        Update_Detail() {
            NProgress.start();
            NProgress.set(0.1);
            this.Submit_Processing_detail = true;
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id === this.detail.detail_id) {
                    // this.convert_unit();
                    for (var k = 0; k < this.units.length; k++) {
                        if (this.units[k].id == this.detail.sale_unit_id) {
                            if (this.units[k].operator == "/") {
                                this.details[i].stock =
                                    this.detail.fix_stock *
                                    this.units[k].operator_value;
                                this.details[i].unitSale =
                                    this.units[k].ShortName;
                            } else {
                                this.details[i].stock =
                                    this.detail.fix_stock /
                                    this.units[k].operator_value;
                                this.details[i].unitSale =
                                    this.units[k].ShortName;
                            }
                        }
                    }

                    if (this.details[i].stock < this.details[i].quantity) {
                        this.details[i].quantity = this.details[i].stock;
                    } else {
                        this.details[i].quantity = 1;
                    }

                    this.details[i].Unit_price = this.detail.Unit_price;
                    this.details[i].tax_percent = this.detail.tax_percent;
                    this.details[i].tax_method = this.detail.tax_method;
                    this.details[i].discount_Method =
                        this.detail.discount_Method;
                    this.details[i].discount = this.detail.discount;
                    this.details[i].sale_unit_id = this.detail.sale_unit_id;
                    this.details[i].imei_number = this.detail.imei_number;

                    if (this.details[i].discount_Method == "2") {
                        //Fixed
                        this.details[i].DiscountNet = this.details[i].discount;
                    } else {
                        //Percentage %
                        this.details[i].DiscountNet = parseFloat(
                            (this.details[i].Unit_price *
                                this.details[i].discount) /
                                100
                        );
                    }

                    if (this.details[i].tax_method == "1") {
                        //Exclusive
                        this.details[i].Net_price = this.formatNumber(
                            parseFloat(
                                this.details[i].Unit_price -
                                    this.details[i].DiscountNet
                            ),
                            3
                        );

                        this.details[i].taxe = parseFloat(
                            (this.details[i].tax_percent *
                                (this.details[i].Unit_price -
                                    this.details[i].DiscountNet)) /
                                100
                        );
                    } else {
                        //Inclusive
                        this.details[i].Net_price = this.formatNumber(
                            parseFloat(
                                (this.details[i].Unit_price -
                                    this.details[i].DiscountNet) /
                                    (this.details[i].tax_percent / 100 + 1)
                            ),
                            3
                        );

                        this.details[i].taxe = parseFloat(
                            this.details[i].Unit_price -
                                this.details[i].Net_price -
                                this.details[i].DiscountNet
                        );
                    }

                    this.$forceUpdate();
                }
            }
            this.Calcul_Total();

            setTimeout(() => {
                NProgress.done();
                this.Submit_Processing_detail = false;
                this.$bvModal.hide("form_Update_Detail");
            }, 1000);
        },


        

        // Search Products
        search() {
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }

            const searchTerm = this.normalizeSearchText(
                this.search_input
            ).trim();

            if (searchTerm.length < 1) {
                this.product_filter = [];
                return;
            }
            if (
                this.sale.warehouse_id != "" &&
                this.sale.warehouse_id != null
            ) {
                this.timer = setTimeout(() => {
                    const product_filter = this.products.filter((product) => {
                        const code = this.normalizeSearchText(product.code);
                        const barcode = this.normalizeSearchText(
                            product.barcode
                        );

                        return (
                            code === searchTerm ||
                            barcode.includes(searchTerm)
                        );
                    });

                    if (product_filter.length === 1) {
                        this.SearchProduct(product_filter[0]);
                        return;
                    }

                    this.product_filter = this.products.filter((product) => {
                        const name = this.normalizeSearchText(product.name);
                        const code = this.normalizeSearchText(product.code);
                        const barcode = this.normalizeSearchText(
                            product.barcode
                        );

                        return (
                            name.includes(searchTerm) ||
                            code.includes(searchTerm) ||
                            barcode.includes(searchTerm)
                        );
                    });
                }, 800);
            } else {
                this.makeToast(
                    "warning",
                    this.$t("SelectWarehouse"),
                    this.$t("Warning")
                );
            }
        },

        //------------------------- get Result Value Search Product

        getResultValue(result) {
            if (!result) {
                return "";
            }
            const code =
                result.code !== null && result.code !== undefined
                    ? String(result.code)
                    : "";
            const name =
                result.name !== null && result.name !== undefined
                    ? String(result.name)
                    : "";
            if (code && name) {
                return `${code} (${name})`;
            }
            return code || name;
        },

        //------------------------- Submit Search Product

        SearchProduct(result) {
            this.product = {};
            const selectedCode =
                result && result.code !== null && result.code !== undefined
                    ? String(result.code)
                    : "";

            if (
                this.details.length > 0 &&
                this.details.some(
                    (detail) =>
                        String(
                            detail && detail.code !== undefined
                                ? detail.code
                                : ""
                        ) === selectedCode
                )
            ) {
                this.makeToast(
                    "warning",
                    this.$t("AlreadyAdd"),
                    this.$t("Warning")
                );
            } else {
                this.product.code = selectedCode;
                this.product.stock = result.qte_sale;
                this.product.fix_stock = result.qte;
                if (result.qte_sale < 1) {
                    this.product.quantity = result.qte_sale;
                } else {
                    this.product.quantity = 1;
                }
                this.product.product_variant_id = result.product_variant_id;
                this.Get_Product_Details(result.id);
            }

            this.search_input = "";
            this.$refs.product_autocomplete.value = "";
            this.product_filter = [];
        },

        //---------------------- Event Select Warehouse ------------------------------\\
        Selected_Warehouse(value) {
            this.search_input = "";
            this.product_filter = [];
            this.Get_Products_By_Warehouse(value);
        },

        //------------------------------------ Get Products By Warehouse ---------------------------------\\

        Get_Products_By_Warehouse(id) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    "get_Products_by_warehouse/" +
                        id +
                        "?stock=" +
                        1 +
                        "&is_sale=" +
                        1
                )
                .then((response) => {
                    const products = Array.isArray(response.data)
                        ? response.data
                        : [];

                    this.products = products.map((product) => ({
                        ...product,
                        name:
                            product && product.name !== undefined
                                ? String(product.name)
                                : "",
                        code:
                            product && product.code !== undefined
                                ? String(product.code)
                                : "",
                        barcode:
                            product && product.barcode !== undefined
                                ? String(product.barcode)
                                : "",
                    }));
                    NProgress.done();
                })
                .catch(() => {
                    this.products = [];
                    NProgress.done();
                });
        },

        //----------------------------------------- Add Product to order list -------------------------\\
        add_product() {
            if (this.details.length > 0) {
                // this.Last_Detail_id();
                this.product.detail_id = (this.details.length)+1;
            } else if (this.details.length === 0) {
                this.product.detail_id = 1;
            }

            // this.details.push(this.product);
            this.details.unshift(this.product);

            if (this.product.is_imei) {
                this.Modal_Updat_Detail(this.product);
            }

            console.log(this.details);
        },

        //-----------------------------------Verified QTY ------------------------------\\
        Verified_Qty() {
           
            this.$forceUpdate();
            this.Calcul_Total();
        },

        //-----------------------------------increment QTY ------------------------------\\

        increment(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == id) {
                        this.formatNumber(this.details[i].quantity++, 2);
                }
            }
            this.$forceUpdate();
            this.Calcul_Total();
        },

        //-----------------------------------decrement QTY ------------------------------\\

        decrement(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == id) {
                    if (detail.quantity - 1 > 0) {
                            this.formatNumber(this.details[i].quantity--, 2);
                    }
                }
            }
            this.$forceUpdate();
            this.Calcul_Total();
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

        getCurrencyByIndex(index) {
            if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
                return null;
            }
            const parsedIndex = Number.isInteger(index)
                ? index
                : parseInt(index, 10);
            if (Number.isNaN(parsedIndex)) {
                return null;
            }
            return this.currencies[parsedIndex] || null;
        },

        getCurrencyRate(index) {
            const currency = this.getCurrencyByIndex(index);
            return currency && currency.rate ? currency.rate : 1;
        },

        getCurrencyCode(index) {
            const currency = this.getCurrencyByIndex(index);
            return currency && currency.code ? currency.code : "";
        },

        getCurrencyIndexById(currencyId) {
            if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
                return -1;
            }
            return this.currencies.findIndex(
                (currency) => String(currency.id) === String(currencyId)
            );
        },

        //-----------------------------------------Calcul Total ------------------------------\\
        Calcul_Total() {
            this.total = 0;
            for (var i = 0; i < this.details.length; i++) {
                var tax = this.details[i].taxe * this.details[i].quantity;
                this.details[i].subtotal = parseFloat(
                    this.details[i].quantity * this.details[i].Net_price + tax
                );
                this.details[i].subtotal = parseFloat(
                    this.details[i].subtotal -
                        this.details[i].DiscountNet * this.details[i].quantity
                );
                const detailRate = this.getCurrencyRate(
                    this.details[i].currentIndex
                );
                const totalRate = this.getCurrencyRate(this.totalCurrencyId);
                this.total = parseFloat(
                    this.total +
                        (this.details[i].subtotal / detailRate) * totalRate
                );
            }

            const total_without_discount = parseFloat(
                this.total - this.sale.discount
            );
            this.sale.TaxNet = parseFloat(
                (total_without_discount * this.sale.tax_rate) / 100
            );
            this.GrandTotal = parseFloat(
                total_without_discount + this.sale.TaxNet + this.sale.shipping
            );

            var grand_total = this.GrandTotal.toFixed(2);
            this.GrandTotal = parseFloat(grand_total);

            if (this.payment.status == "paid") {
                this.payment.amount = this.formatNumber(this.GrandTotal, 2);
            }
        },

        //-----------------------------------Delete Detail Product ------------------------------\\
        delete_Product_Detail(id) {
            for (var i = 0; i < this.details.length; i++) {
                if (id === this.details[i].detail_id) {
                    this.details.splice(i, 1);
                    this.Calcul_Total();
                }
            }
        },

        //-----------------------------------verified Order List ------------------------------\\

        verifiedForm() {
            if (this.details.length <= 0) {
                this.makeToast(
                    "warning",
                    this.$t("AddProductToList"),
                    this.$t("Warning")
                );
                return false;
            } else {
                var count = 0;
                for (var i = 0; i < this.details.length; i++) {
                    if (
                        this.details[i].quantity == "" ||
                        this.details[i].quantity === 0
                    ) {
                        count += 1;
                    }
                }

                if (count > 0) {
                    this.makeToast(
                        "warning",
                        this.$t("AddQuantity"),
                        this.$t("Warning")
                    );

                    return false;
                } else {
                    return true;
                }
            }
        },

        //---------- keyup OrderTax
        keyup_OrderTax() {
            if (isNaN(this.sale.tax_rate)) {
                this.sale.tax_rate = 0;
            } else if (this.sale.tax_rate == "") {
                this.sale.tax_rate = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        //---------- keyup Discount

        keyup_Discount() {
            if (isNaN(this.sale.discount)) {
                this.sale.discount = 0;
            } else if (this.sale.discount == "") {
                this.sale.discount = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        //---------- keyup Shipping

        keyup_Shipping() {
            if (isNaN(this.sale.shipping)) {
                this.sale.shipping = 0;
            } else if (this.sale.shipping == "") {
                this.sale.shipping = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        async processPayment() {
            this.paymentProcessing = true;
            const { token, error } = await this.stripe.createToken(
                this.cardElement
            );
            if (error) {
                this.paymentProcessing = false;
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("InvalidData"),
                    this.$t("Failed")
                );
            } else {
                axios
                    .post("sales", {
                        date: this.sale.date,
                        client_id: this.sale.client_id,
                        warehouse_id: this.sale.warehouse_id,
                        statut: this.sale.statut,
                        notes: this.sale.notes,
                        tax_rate: this.sale.tax_rate ? this.sale.tax_rate : 0,
                        TaxNet: this.sale.TaxNet ? this.sale.TaxNet : 0,
                        discount: this.sale.discount ? this.sale.discount : 0,
                        shipping: this.sale.shipping ? this.sale.shipping : 0,
                        GrandTotal: this.GrandTotal,
                        details: this.details,
                        payment: this.payment,
                        amount: parseFloat(this.payment.amount).toFixed(2),
                        received_amount: parseFloat(
                            this.payment.received_amount
                        ).toFixed(2),
                        change: parseFloat(
                            this.payment.received_amount - this.payment.amount
                        ).toFixed(2),
                        token: token.id,
                    })
                    .then((response) => {
                        this.paymentProcessing = false;
                        this.makeToast(
                            "success",
                            this.$t("Create.TitleSale"),
                            this.$t("Success")
                        );
                        NProgress.done();
                        this.$router.push({ name: "index_sales" });
                    })
                    .catch((error) => {
                        this.paymentProcessing = false;
                        NProgress.done();
                        this.makeToast(
                            "danger",
                            this.$t("InvalidData"),
                            this.$t("Failed")
                        );
                    });
            }
        },
        //--------------------------------- Create Sale -------------------------\\
        Create_Sale() {
            if (this.verifiedForm()) {
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                if (this.payment.Reglement == "credit card") {
                    if (this.stripe_key != "") {
                        this.processPayment();
                    } else {
                        this.makeToast(
                            "danger",
                            this.$t("credit_card_account_not_available"),
                            this.$t("Failed")
                        );
                        NProgress.done();
                    }
                } else {
                    this.paymentProcessing = true;
                    axios
                        .post("sales", {
                            date: this.sale.date,
                            client_id: this.sale.client_id,
                            warehouse_id: this.sale.warehouse_id,
                            statut: this.sale.statut,
                            customeBillNumber: this.sale.customeBillNumber,
                            notes: this.sale.notes,
                            tax_rate: this.sale.tax_rate
                                ? this.sale.tax_rate
                                : 0,
                            TaxNet: this.sale.TaxNet ? this.sale.TaxNet : 0,
                            discount: this.sale.discount
                                ? this.sale.discount
                                : 0,
                            shipping: this.sale.shipping
                                ? this.sale.shipping
                                : 0,
                            GrandTotal: this.GrandTotal,
                            account:this.moneyAccount,
                            generalCurrencyId: this.generalCurrencyId,
                            details: this.details,
                            payment: this.payment,
                            exchangeMoneyAccount_id:this.exchangeMoneyAccount.id,
                        exchangeAmount:this.fromCurrencyAmmount,
                            amount: parseFloat(this.payment.amount).toFixed(2),
                            received_amount: parseFloat(
                                this.payment.received_amount
                            ).toFixed(2),
                            change: parseFloat(
                                this.payment.received_amount -
                                    this.payment.amount
                            ).toFixed(2),
                        })
                        .then((response) => {
                            this.makeToast(
                                "success",
                                this.$t("Create.TitleSale"),
                                this.$t("Success")
                            );
                            NProgress.done();
                            this.paymentProcessing = false;
                            this.$router.push({ name: "index_sales" });
                        })
                        .catch((error) => {
                            NProgress.done();
                            this.paymentProcessing = false;
                            this.makeToast(
                                "danger",
                                this.$t("InvalidData"),
                                this.$t("Failed")
                            );
                        });
                }
            }
        },

        positionUnitDropdown(
            dropdownList,
            component,
            { width, top, left }
        ) {
            const scrollY = window.scrollY || window.pageYOffset || 0;
            const toggle =
                component && component.$refs ? component.$refs.toggle : null;
            const toggleRect = toggle ? toggle.getBoundingClientRect() : null;
            const parsedTop = typeof top === "string" ? parseFloat(top) : top;
            const parsedLeft =
                typeof left === "string" ? parseFloat(left) : left;
            const toggleHeight = toggleRect ? toggleRect.height : 0;
            const toggleTop = toggleRect
                ? toggleRect.top + scrollY
                : Math.max(0, parsedTop - toggleHeight);
            const spaceAbove = toggleTop - scrollY;
            const maxHeight = Math.min(
                260,
                Math.max(120, spaceAbove - 8)
            );
            const computedTop = Math.max(scrollY + 8, toggleTop - maxHeight);

            dropdownList.style.width =
                typeof width === "string" ? width : `${width}px`;
            dropdownList.style.top = `${computedTop}px`;
            dropdownList.style.left =
                typeof left === "string" ? left : `${parsedLeft}px`;
            dropdownList.style.bottom = "auto";
            dropdownList.style.zIndex = "99999";
            dropdownList.style.maxHeight = `${maxHeight}px`;
            dropdownList.style.overflowY = "auto";
            dropdownList.style.overflowX = "hidden";
            dropdownList.classList.add("sales-unit-dropdown");
        },

        //-------------------------------- Get Last Detail Id -------------------------\\
        Last_Detail_id() {
            this.product.detail_id = 0;
            var len = this.details.length;
            this.product.detail_id = this.details[len - 1].detail_id + 1;
        },

        //---------------------------------Get Product Details ------------------------\\

        Get_Product_Details(product_id) {
            axios.get("products/" + product_id).then((response) => {
                console.log(response.data);

                this.product.discount = 0;

                this.product.currentIndex = 0;

                this.product.DiscountNet = 0;
                this.product.discount_Method = "2";
                this.product.product_id = response.data.id;
                this.product.name = response.data.name;
                this.product.Net_price = response.data.Net_price;
                this.product.Unit_price = response.data.Unit_price;
                this.product.taxe = response.data.tax_price;
                this.product.tax_method = response.data.tax_method;
                this.product.tax_percent = response.data.tax_percent;
                this.product.unitSale = response.data.unitSale;
                this.product.fix_price = response.data.fix_price;
                this.product.sale_unit_id = response.data.sale_unit_id;
                this.product.is_imei = response.data.is_imei;
                this.product.imei_number = "";
                this.product.currency_id = response.data.currency_id;
                this.product.currentUnits = response.data.units;
                const apiIndex = response.data.currentIndex;
                const indexByCurrency = this.getCurrencyIndexById(
                    response.data.currency_id
                );
                const safeIndex = this.getCurrencyByIndex(apiIndex)
                    ? apiIndex
                    : indexByCurrency >= 0
                    ? indexByCurrency
                    : 0;
                this.product.currentIndex = safeIndex;
                this.add_product();
                this.Calcul_Total();
            });
        },

        //---------------------------------------Get Elements ------------------------------\\
        GetElements() {
            axios
                .get("sales/create")
                .then((response) => {
                    const data =
                        response && response.data ? response.data : {};
                    const moneyAccounts = Array.isArray(data.moneyAccounts)
                        ? data.moneyAccounts
                        : [];
                    const currencies = Array.isArray(data.currencies)
                        ? data.currencies
                        : [];
                    const clients = Array.isArray(data.clients)
                        ? data.clients
                        : [];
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

                    this.moneyAccounts = moneyAccounts;
                    this.exchangeMoneyAccounts = moneyAccounts;
                    this.currencies = currencies;
                    this.generalCurrencyId =
                        data.currency_id !== undefined &&
                        data.currency_id !== null
                            ? data.currency_id
                            : null;
                    this.totalCurrencyId = 0;
                    this.currencies.forEach((currency, i) => {
                        if (currency.id === this.generalCurrencyId) {
                            this.totalCurrencyId = i; // Assign the index if currency is found
                        }
                    });
                    this.clients = clients;
                    this.warehouses = warehouses;
                    this.stripe_key =
                        data.stripe_key !== undefined &&
                        data.stripe_key !== null
                            ? data.stripe_key
                            : "";
                    this.isLoading = false;
                })
                .catch((response) => {
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },

        //------------- Submit Validation Create & Edit Customer
        Submit_Customer() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            const customerNameValue =
                this.client && typeof this.client.name === "string"
                    ? this.client.name.trim()
                    : "";
            this.client.name = customerNameValue;
            const validationPromise = this.$refs.customerNameProvider
                ? this.$refs.customerNameProvider.validate(customerNameValue)
                : this.$refs.Create_Customer.validate();
            validationPromise.then((result) => {
                const success =
                    typeof result === "boolean"
                        ? result
                        : !!(result && result.valid);
                if (!success) {
                    NProgress.done();
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    this.Create_Client();
                }
            });
        },
        //---------------------------------------- Create new Customer -------------------------------\\
        Create_Client() {
            axios
                .post("clients", {
                    name: this.client.name,
                    email: this.client.email,
                    phone: this.client.phone,
                    tax_number: this.client.tax_number,
                    country: this.client.country,
                    city: this.client.city,
                    adresse: this.client.adresse,
                })
                .then((response) => {
                    NProgress.done();
                    this.makeToast(
                        "success",
                        this.$t("Create.TitleCustomer"),
                        this.$t("Success")
                    );
                    this.Get_Client_Without_Paginate();
                    this.$bvModal.hide("New_Customer");
                    this.reset_Form_client();
                    if (this.$refs.Create_Customer) {
                        this.$refs.Create_Customer.reset();
                    }
                })
                .catch((error) => {
                    NProgress.done();
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },
        //------------------------------ New Model (create Customer) -------------------------------\\
        New_Client() {
            this.reset_Form_client();
            if (this.$refs.Create_Customer) {
                this.$refs.Create_Customer.reset();
            }
            this.$bvModal.show("New_Customer");
        },
        //-------------------------------- reset Form -------------------------------\\
        reset_Form_client() {
            this.client = {
                id: "",
                name: "",
                email: "",
                phone: "",
                tax_number: "",
                country: "",
                city: "",
                adresse: "",
            };
        },
        //------------------------------------ Get Clients Without Paginate -------------------------\\
        Get_Client_Without_Paginate() {
            axios
                .get("get_clients_without_paginate")
                .then(({ data }) => (this.clients = data));
        },
    },

    //----------------------------- Created function-------------------
    created() {
        this.GetElements();
    },
};
</script>

<style>
.sales-create-page .table-responsive {
    overflow-x: auto !important;
    overflow-y: visible !important;
}

.sales-create-page .table-responsive .v-select {
    position: relative;
    z-index: 3;
}

.sales-create-page .table-responsive .vs--open {
    z-index: 10;
}

.sales-create-page .table-responsive .vs__dropdown-menu {
    z-index: 3000 !important;
}

.sales-create-page .sales-qty-btn.btn.btn-sm {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 0.35rem;
    font-size: 0.9rem;
    line-height: 1;
    height: auto;
    min-width: 1.4rem;
    text-align: center;
}

.sales-unit-dropdown {
    z-index: 99999 !important;
    max-height: 260px !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
}

.sales-create-page .card {
    overflow: visible !important;
}
</style>


