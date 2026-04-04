<template>
    <div class="main-content">
        <breadcumb :page="$t('AddPurchase')" :folder="$t('ListPurchases')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <validation-observer ref="create_purchase" v-if="!isLoading">
            <b-form @submit.prevent="Submit_Purchase">
                <b-row>
                    <b-col lg="12" md="12" sm="12">
                        <b-card>
                            <b-row>
                                <!-- date  -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        ref="createPurchaseDateProvider"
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
                                                v-model="purchase.date"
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
                                <!-- Supplier -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        ref="createPurchaseSupplierProvider"
                                        name="Supplier"
                                        :rules="{ required: true }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="$t('Supplier') + ' ' + '*'"
                                        >
                                            <v-select
                                                :dir="
                                                    purchaseSupplierSelectDirection
                                                "
                                                :class="{
                                                    'is-invalid':
                                                        !!validationContext.errors.length,
                                                }"
                                                style="width: 100%"
                                                :state="
                                                    validationContext.errors[0]
                                                        ? false
                                                        : validationContext.valid
                                                        ? true
                                                        : null
                                                "
                                                v-model="purchase.supplier_id"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Supplier')
                                                "
                                                :options="
                                                    suppliers.map(
                                                        (suppliers) => ({
                                                            label: formatSupplierOptionLabel(
                                                                suppliers
                                                            ),
                                                            value: suppliers.id,
                                                        })
                                                    )
                                                "
                                                @input="validationContext.validate"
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
                                                    @click="New_Provider()"
                                                >
                                                    <span>
                                                        <i
                                                            class="i-Add-User"
                                                        ></i>
                                                    </span>
                                                </b-button>
                                            </b-input-group-append>
                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                                <!-- warehouse -->
                                <b-col lg="4" md="4" sm="12" class="mb-3">
                                    <validation-provider
                                        ref="createPurchaseWarehouseProvider"
                                        name="warehouse"
                                        :rules="{ required: true }"
                                        v-slot="validationContext"
                                    >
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
                                                :disabled="details.length > 0"
                                                @input="
                                                    (value) => {
                                                        Selected_Warehouse(value);
                                                        validationContext.validate(value);
                                                    }
                                                "
                                                v-model="purchase.warehouse_id"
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
                                                validationContext.errors[0]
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
                                                class="autocomplete-result"
                                                v-for="product_fil in product_filter"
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

                                <!-- Order products  -->
                                <b-col md="12">
                                    <h5>{{ $t("order_products") }} *</h5>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="bg-gray-300">
                                                <tr>
                                                    <th scope="col">#</th>
                                                    <th scope="col">
                                                        {{ $t("ProductName") }}
                                                    </th>

                                                    <th
                                                        scope="col"
                                                        v-if="is_expiryDate"
                                                    >
                                                        {{ $t("ExpireDate") }}
                                                    </th>
                                                    <th scope="col">
                                                        {{
                                                            $t("Net_Unit_Cost")
                                                        }}
                                                    </th>
                                                    <th scope="col">
                                                        {{
                                                            $t("Current_stock")
                                                        }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("Qty") }}
                                                    </th>
                                                    <th scope="col">
                                                        {{ $t("Discount") }}
                                                    </th>
                                                    <!-- <th scope="col">
                                                        {{ $t("Tax") }}
                                                    </th> -->
                                                    <th scope="col">
                                                        {{ $t("SubTotal") }}
                                                    </th>
                                                    <th
                                                        scope="col"
                                                        class="text-center"
                                                    >
                                                        <i
                                                            class="fa fa-trash"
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

                                                    <!-- locale="en,fa" -->
                                                    <span v-if="is_expiryDate">
                                                        <td
                                                            v-if="
                                                                detail.check_expiry_date ==
                                                                1
                                                            "
                                                            style="
                                                                display: flex;
                                                            "
                                                        >
                                                            <date-picker
                                                                key="index"
                                                                v-model="
                                                                    detail.expiry_date
                                                                "
                                                                @change="
                                                                    handleDateChange(
                                                                        index
                                                                    )
                                                                "
                                                                :locale="
                                                                    detail.currentLocale
                                                                "
                                                            ></date-picker>
                                                            <select
                                                                v-model="
                                                                    detail.currentLocale
                                                                "
                                                                @change="
                                                                    changeLocale(
                                                                        index
                                                                    )
                                                                "
                                                                style="
                                                                    padding: 0.4em;
                                                                "
                                                            >
                                                                <option
                                                                    value="en"
                                                                >
                                                                    Milade
                                                                </option>

                                                                <option
                                                                    value="fa"
                                                                >
                                                                    Hijre
                                                                </option>
                                                            </select>
                                                        </td>
                                                        <td v-else>
                                                            <span class="badge"
                                                                >expiry date not
                                                                sat</span
                                                            >
                                                        </td>
                                                    </span>

                                                    <!-- <td>
                                                        <div
                                                            style="
                                                                display: flex;
                                                                align-items: center;
                                                                width: 120px;
                                                            "
                                                        >
                                                            {{
                                                                currentUser.currency
                                                            }}

                                                            <b-input-group
                                                                style="
                                                                    width: 110px;
                                                                    margin-left: 5px;
                                                                "
                                                            >
                                                                <input
                                                                    type="text"
                                                                    class="form-control"
                                                                    v-model.number="
                                                                        detail.Net_cost
                                                                    "
                                                                    @keyup="
                                                                        inputPurchase
                                                                    "
                                                                />
                                                            </b-input-group>
                                                        </div>
                                                    </td> -->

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
                                                                                getCurrencyCode(detail.currentIndex)
                                                                            }}
                                                                        </button>
                                                                    </div>
                                                                    <input
                                                                        v-model.number="
                                                                            detail.Net_cost
                                                                        "
                                                                        @keyup="
                                                                            inputPurchase
                                                                        "
                                                                        type="text"
                                                                        placeholder="Amount"
                                                                        class="form-control"
                                                                    />
                                                                </div>
                                                            </div>
                                                        </fieldset>
                                                    </td>

                                                    <td>
                                                        <span
                                                            class="badge badge-outline-warning"
                                                            >{{ detail.stock }}
                                                            {{
                                                                detail.unitPurchase
                                                            }}</span
                                                        >
                                                    </td>
                                                    <td>
                                                        <div class="quantity">
                                                            <b-input-group>
                                                                <b-input-group-prepend>
                                                                    <span
                                                                        class="btn btn-primary btn-sm purchase-qty-btn"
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
                                                                    :min="0.0"
                                                                    v-model.number="
                                                                        detail.quantity
                                                                    "
                                                                />
                                                                <b-input-group-append>
                                                                    <span
                                                                        class="btn btn-primary btn-sm purchase-qty-btn"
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
                                                    <!-- {{
                                                        currentUser.currency
                                                    }} -->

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
                                                                    getCurrencyCode(detail.currentIndex)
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
                                                        {{
                                                            getCurrencyCode(detail.currentIndex)
                                                        }}

                                                        <b-input-group style="width:80px;margin-left: 5px;">
                                                            <input type="text" class="form-control"
                                                                v-model.number="detail.DiscountNet" @keyup="inputDiscount(index)">

                                                        </b-input-group>
                                                    </td> -->
                                                    <!-- {{
                                                        formatNumber(
                                                            detail.DiscountNet *
                                                                detail.quantity,
                                                            2
                                                        )
                                                    }} -->
                                                    <!-- {{
                                                        currentUser.currency
                                                    }} -->
                                                    <!-- <td>
                                                        {{ getCurrencyCode(detail.currentIndex) }}
                                                        {{
                                                            formatNumber(
                                                                detail.taxe *
                                                                detail.quantity,
                                                                2
                                                            )
                                                        }}
                                                    </td> -->
                                                    <td>
                                                        <!-- {{
                                                            currentUser.currency
                                                        }} -->
                                                        {{
                                                            getCurrencyCode(detail.currentIndex)
                                                        }}
                                                        {{
                                                            detail.subtotal.toFixed(
                                                                2
                                                            )
                                                        }}
                                                    </td>
                                                    <td>
                                                        <!-- <i @click="Modal_Updat_Detail(detail)"
                                                            class="i-Edit text-25 text-success"></i> -->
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
                                                    <span>
                                                        <!-- {{
                                                        currentUser.currency
                                                    }} -->
                                                        {{
                                                            currencies[
                                                                totalCurrencyId
                                                            ]?.code
                                                        }}
                                                        {{
                                                            purchase.TaxNet.toFixed(
                                                                2
                                                            )
                                                        }}
                                                        ({{
                                                            formatNumber(
                                                                purchase.tax_rate,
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
                                                    <!-- {{ currentUser.currency }} -->
                                                    {{
                                                        currencies[
                                                            totalCurrencyId
                                                        ]?.code
                                                    }}
                                                    {{
                                                        purchase.discount.toFixed(
                                                            2
                                                        )
                                                    }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="bold">
                                                    {{ $t("Shipping") }}
                                                </td>
                                                <td>
                                                    <!-- {{ currentUser.currency }} -->
                                                    {{
                                                        currencies[
                                                            totalCurrencyId
                                                        ]?.code
                                                    }}
                                                    {{
                                                        purchase.shipping.toFixed(
                                                            2
                                                        )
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
                                                        <!-- {{
                                                        currentUser.currency
                                                    }} -->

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
                                                        }}</span
                                                    >
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Order Tax  -->
                                <b-col lg="3" md="3" sm="12" class="mb-3">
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
                                                        purchase.tax_rate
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
                                <b-col lg="3" md="3" sm="12" class="mb-3">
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
                                                        purchase.discount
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
                                <b-col lg="3" md="3" sm="12" class="mb-3">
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
                                                        purchase.shipping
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
                                <b-col lg="3" md="3" sm="12" class="mb-3">
                                    <validation-provider
                                        ref="createPurchaseStatusProvider"
                                        name="Status"
                                        :rules="{ required: true }"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group
                                            :label="$t('Status') + ' ' + '*'"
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
                                                v-model="purchase.statut"
                                                :reduce="(label) => label.value"
                                                :placeholder="
                                                    $t('Choose_Status')
                                                "
                                                :options="[
                                                    {
                                                        label: 'received',
                                                        value: 'received',
                                                    },
                                                    {
                                                        label: 'pending',
                                                        value: 'pending',
                                                    },
                                                    {
                                                        label: 'ordered',
                                                        value: 'ordered',
                                                    },
                                                ]"
                                                @input="validationContext.validate"
                                            ></v-select>

                                            <b-form-invalid-feedback>{{
                                                validationContext.errors[0]
                                            }}</b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>
                                </b-col>

                               
    <b-col lg="3" md="3" sm="12" class="mb-3">
                                   
                                        <b-form-group :label="$t('CustomBillNumber')">
                                            <b-input-group>
                                                <b-form-input
                                                 
                                                    aria-describedby="CustomBillNumber-feedback"
                                                    label="CustomBillNumber"
                                                    v-model="
                                                        purchase.customeBillNumber
                                                    "
                                                ></b-form-input>
                                            </b-input-group>
                                           
                                        </b-form-group>
                                   
                                </b-col>

                                <b-col md="12">
                                    <b-form-group :label="$t('Note')">
                                        <textarea
                                            v-model="purchase.notes"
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
                                            @click="Submit_Purchase"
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

        <!-- Show Modal Update Detail Product -->
        <validation-observer ref="Update_Detail_purchase">
            <b-modal
                hide-footer
                size="lg"
                id="form_Update_Detail"
                :title="detail.name"
                @shown="resetPurchaseDetailValidation"
            >
                <b-form @submit.prevent="submit_Update_Detail">
                    <b-row>
                        <!-- Unit Cost -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Product Cost"
                                :rules="{
                                    required: true,
                                    regex: /^\d*\.?\d*$/,
                                }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('ProductCost') + ' ' + '*'"
                                    id="cost-input"
                                >
                                    <b-form-input
                                        label="Product Cost"
                                        v-model.number="detail.Unit_cost"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="cost-feedback"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="cost-feedback"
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
                                            v-model.number="detail.tax_percent"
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

                        <!-- Unit Purchase -->
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="Unit Purchase"
                                :rules="{ required: true }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group
                                    :label="$t('UnitPurchase') + ' ' + '*'"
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
                                        v-model="detail.purchase_unit_id"
                                        :placeholder="
                                            $t('Choose_Unit_Purchase')
                                        "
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

        <!-- Add & Edit Provider -->
        <validation-observer ref="Create_Provider">
            <b-modal
                hide-footer
                size="lg"
                id="New_Provider"
                :title="editmode ? $t('Edit') : $t('Add')"
            >
                <b-form @submit.prevent="Submit_Provider">
                    <b-row>
                        <!-- Provider Name -->
                        <b-col md="6" sm="12">
                            <validation-provider
                                ref="providerNameProvider"
                                :value="provider.name"
                                name="Name Provider"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('SupplierName') + ' ' + '*'"
                                >
                                    <b-form-input
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="name-feedback"
                                        label="name"
                                        v-model="provider.name"
                                        :placeholder="$t('SupplierName')"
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

                        <!-- Provider Email -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Email')">
                                <b-form-input
                                    label="email"
                                    v-model="provider.email"
                                    :placeholder="$t('Email')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Provider Phone -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Phone')">
                                <b-form-input
                                    label="Phone"
                                    v-model="provider.phone"
                                    :placeholder="$t('Phone')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Provider Country -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Country')">
                                <b-form-input
                                    label="Country"
                                    v-model="provider.country"
                                    :placeholder="$t('Country')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Provider City -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('City')">
                                <b-form-input
                                    label="City"
                                    v-model="provider.city"
                                    :placeholder="$t('City')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Provider Tax_Number -->
                        <b-col md="6" sm="12">
                            <b-form-group :label="$t('Tax_Number')">
                                <b-form-input
                                    label="Tax_Number"
                                    v-model="provider.tax_number"
                                    :placeholder="$t('Tax_Number')"
                                ></b-form-input>
                            </b-form-group>
                        </b-col>

                        <!-- Provider Adress -->
                        <b-col md="12" sm="12">
                            <b-form-group :label="$t('Adress')">
                                <textarea
                                    label="Adress"
                                    class="form-control"
                                    rows="4"
                                    v-model="provider.adresse"
                                    :placeholder="$t('Adress')"
                                ></textarea>
                            </b-form-group>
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
    </div>
</template>

<script>
import DatePicker from "vue-persian-datetime-picker";
import jMoment from "moment-jalaali";
import { mapActions, mapGetters } from "vuex";
import { getDocumentDirection } from "../../../../utils/language-direction";

import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Create Purchase",
    },

    data() {
        return {
            // currencies: [
            //     { symbol: '$', name: 'USD' },
            //     { symbol: '€', name: 'EUR' },
            //     { symbol: '¥', name: 'JPY' },
            //     // Add more currencies as needed
            // ],
            currencies: [],
            // currentIndex: 0,
            expireDate: [],
            date: "",
            is_expiryDate: false,
            detailExpirationDates: {},
            focused: false,
            date: null,
            timer: null,
            search_input: "",
            product_filter: [],

            isLoading: true,
            SubmitProcessing: false,
            Submit_Processing_detail: false,
            warehouses: [],
            suppliers: [],
            provider: {
                id: "",
                name: "",
                code: "",
                phone: "",
                email: "",
                tax_number: "",
                country: "",
                city: "",
                adresse: "",
            },
            products: [],
            details: [],
            units: [],
            detail: {
                quantity: "",
                discount: "",
                Unit_cost: "",
                discount_Method: "",
                tax_percent: "",
                tax_method: "",
                currentLocale: "en",
                imei_number: "",
                expiry_date: jMoment(),
                ProductExpiryDate: jMoment(),
            },
            purchases: [],
            purchase: {
                id: "",
                date: new Date().toISOString().slice(0, 10),
                statut: "received",
                notes: "",
                supplier_id: "",
                warehouse_id: "",
                tax_rate: 0,
                TaxNet: 0,
                customeBillNumber:"",
                shipping: 0,
                discount: 0,
            },
            // cuurentLocale:"en",
            total: 0,
            GrandTotal: 0,
            totalCurrencyId: 0,
            generalCurrencyId: 1,

            product: {
                id: "",
                code: "",
                stock: "",
                quantity: 1,
                discount: "",
                DiscountNet: "",
                discount_Method: "",
                name: "",
                unitPurchase: "",
                purchase_unit_id: "",
                fix_stock: "",
                fix_cost: "",
                Net_cost: "",
                Unit_cost: "",
                Total_cost: "",
                subtotal: "",
                product_id: "",
                detail_id: "",
                taxe: "",
                currentIndex: "",
                tax_percent: "",
                check_expiry_date: "",
                tax_method: "",
                product_variant_id: "",
                is_imei: "",
                imei_number: "",
                is_expiry_date: "",
                currency_id: 1,

                expiry_date: "",
            },
        };
    },
    computed: {
        ...mapGetters(["currentUser"]),
        purchaseSupplierSelectDirection() {
            const locale =
                this.$i18n && this.$i18n.locale ? this.$i18n.locale : "en";
            return getDocumentDirection(locale);
        },
    },

    methods: {
        formatSupplierOptionLabel(supplier) {
            if (!supplier) {
                return "";
            }

            return supplier.phone
                ? `${supplier.name} (${supplier.phone})`
                : supplier.name;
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
            this.purchase.discount =
                (this.purchase.discount / previousRate) * nextRate;
            this.purchase.TaxNet =
                (this.purchase.TaxNet / previousRate) * nextRate;
            this.purchase.shipping =
                (this.purchase.shipping / previousRate) * nextRate;

            const nextCurrency = this.getCurrencyByIndex(this.totalCurrencyId);
            if (nextCurrency && nextCurrency.id !== undefined) {
                this.generalCurrencyId = nextCurrency.id;
            }
            this.Calcul_Total();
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
            this.details[i].currentIndex =
                (safeCurrentIndex + 1) % this.currencies.length;
            // console.log(this.currencies[this.details[i].currentIndex]);

            const nextCurrency = this.getCurrencyByIndex(
                this.details[i].currentIndex
            );
            if (nextCurrency && nextCurrency.id !== undefined) {
                this.details[i].currency_id = nextCurrency.id;
            }

            this.details[i].Net_cost =
                (this.details[i].Net_cost /
                    this.getCurrencyRate(previousCurrencyId)) *
                this.getCurrencyRate(this.details[i].currentIndex);

            this.Update_Detail();
        },

        handleDateChange(i) {
            if (this.details[i].currentLocale == "en") {
                this.details[i].ProductExpiryDate = jMoment(
                    this.details[i].expiry_date,
                    "jYYYY/jM/jD"
                ).format("YYYY/MM/DD");
                this.details[i].expiry_date = "";
            } else {
                this.details[i].ProductExpiryDate = this.details[i].expiry_date;
            }
        },

        changeLocale() {
            for (let i = 0; i < this.details; i++) {
                if (this.details[i].currentLocale == "en") {
                    this.details[i].currentLocale = "fa";
                    this.product.currentLocale = "fa";
                } else {
                    this.details[i].currentLocale = "en";
                    this.product.currentLocale = "en";
                }
            }
            this.Update_Detail();
            // this.handleDateChange()
        },
        inputPurchase() {
            // console.log(this.details);
            this.Update_Detail();
        },

        syncCreatePurchaseValidationState() {
            if (this.$refs.create_purchase) {
                this.$refs.create_purchase.reset();
            }
            if (this.$refs.createPurchaseDateProvider) {
                this.$refs.createPurchaseDateProvider.validate(
                    this.purchase.date
                );
            }
            if (this.$refs.createPurchaseStatusProvider) {
                this.$refs.createPurchaseStatusProvider.validate(
                    this.purchase.statut
                );
            }
            if (
                this.purchase.supplier_id &&
                this.$refs.createPurchaseSupplierProvider
            ) {
                this.$refs.createPurchaseSupplierProvider.validate(
                    this.purchase.supplier_id
                );
            }
            if (
                this.purchase.warehouse_id &&
                this.$refs.createPurchaseWarehouseProvider
            ) {
                this.$refs.createPurchaseWarehouseProvider.validate(
                    this.purchase.warehouse_id
                );
            }
        },

        //--- Submit Validate Create Purchase
        Submit_Purchase() {
            this.$refs.create_purchase.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    this.Create_Purchase();
                }
            });
        },
        //---Submit Validation Update Detail
        submit_Update_Detail() {
            if (this.hasPurchaseDetailValues()) {
                this.Update_Detail();
                return;
            }

            this.$refs.Update_Detail_purchase.validate().then((success) => {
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

        hasPurchaseDetailValues() {
            return (
                this.detail.Unit_cost !== "" &&
                this.detail.Unit_cost !== null &&
                this.detail.Unit_cost !== undefined &&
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
                this.detail.purchase_unit_id !== "" &&
                this.detail.purchase_unit_id !== null &&
                this.detail.purchase_unit_id !== undefined
            );
        },

        resetPurchaseDetailValidation() {
            if (this.$refs.Update_Detail_purchase) {
                this.$refs.Update_Detail_purchase.reset();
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
                name: detail.name,
                detail_id: detail.detail_id,
                purchase_unit_id: detail.purchase_unit_id,
                Unit_cost: detail.Unit_cost,
                tax_method: detail.tax_method,
                fix_cost: detail.fix_cost,
                fix_stock: detail.fix_stock,
                stock: detail.stock,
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
                        if (this.units[k].id == this.detail.purchase_unit_id) {
                            if (this.units[k].operator == "/") {
                                this.details[i].stock =
                                    this.detail.fix_stock *
                                    this.units[k].operator_value;
                                this.details[i].unitPurchase =
                                    this.units[k].ShortName;
                            } else {
                                this.details[i].stock =
                                    this.detail.fix_stock /
                                    this.units[k].operator_value;
                                this.details[i].unitPurchase =
                                    this.units[k].ShortName;
                            }
                        }
                    }

                    this.details[i].Unit_cost = this.detail.Unit_cost;
                    this.details[i].tax_percent = this.detail.tax_percent;
                    this.details[i].tax_method = this.detail.tax_method;
                    this.details[i].discount_Method =
                        this.detail.discount_Method;
                    // this.details[i].discount = this.detail.discount;
                    this.details[i].purchase_unit_id =
                        this.detail.purchase_unit_id;
                    this.details[i].imei_number = this.detail.imei_number;
                    // this.details[i].subtotal = this.details[i].subtotal-this.detail.discount * this.detail.quantity;

                    // if (this.details[i].discount_Method == "2") {
                    //     //Fixed
                    //     this.details[i].DiscountNet = this.details[i].discount;
                    // } else {
                    //     //Percentage %
                    //     this.details[i].DiscountNet = parseFloat(
                    //         (this.details[i].Unit_cost *
                    //             this.details[i].discount) /
                    //         100
                    //     );
                    // }

                    // if (this.details[i].tax_method == "1") {
                    //     //Exclusive
                    //     this.details[i].Net_cost = this.formatNumber(
                    //         parseFloat(
                    //             this.details[i].Unit_cost -
                    //             this.details[i].DiscountNet
                    //         ),
                    //         3
                    //     );

                    //     this.details[i].taxe = parseFloat(
                    //         (this.details[i].tax_percent *
                    //             (this.details[i].Unit_cost -
                    //                 this.details[i].DiscountNet)) /
                    //         100
                    //     );
                    // } else {
                    //     //Inclusive
                    //     this.details[i].Net_cost = this.formatNumber(
                    //         parseFloat(
                    //             (this.details[i].Unit_cost -
                    //                 this.details[i].DiscountNet) /
                    //             (this.details[i].tax_percent / 100 + 1),
                    //             3
                    //         )
                    //     );

                    //     this.details[i].taxe = parseFloat(
                    //         this.details[i].Unit_cost -
                    //         this.details[i].Net_cost -
                    //         this.details[i].DiscountNet
                    //     );
                    // }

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

        handleFocus() {
            this.focused = true;
        },

        handleBlur() {
            this.focused = false;
        },

        // Search Products
        search() {
            if (this.timer) {
                clearTimeout(this.timer);
                this.timer = null;
            }

            if (this.search_input.length < 1) {
                return (this.product_filter = []);
            }
            if (
                this.purchase.warehouse_id != "" &&
                this.purchase.warehouse_id != null
            ) {
                this.timer = setTimeout(() => {
                    const product_filter = this.products.filter(
                        (product) =>
                            product.code === this.search_input ||
                            product.barcode.includes(this.search_input)
                    );
                    if (product_filter.length === 1) {
                        this.SearchProduct(product_filter[0]);
                    } else {
                        this.product_filter = this.products.filter(
                            (product) => {
                                return (
                                    product.name
                                        .toLowerCase()
                                        .includes(
                                            this.search_input.toLowerCase()
                                        ) ||
                                    product.code
                                        .toLowerCase()
                                        .includes(
                                            this.search_input.toLowerCase()
                                        ) ||
                                    product.barcode
                                        .toLowerCase()
                                        .includes(
                                            this.search_input.toLowerCase()
                                        )
                                );
                            }
                        );
                    }
                }, 800);
            } else {
                this.makeToast(
                    "warning",
                    this.$t("SelectWarehouse"),
                    this.$t("Warning")
                );
            }
        },

        // get Result Value Search Products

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

        // Submit Search Products

        SearchProduct(result) {
            this.product = {};
            if (
                this.details.length > 0 &&
                this.details.some((detail) => detail.code === result.code)
            ) {
                this.makeToast(
                    "warning",
                    this.$t("AlreadyAdd"),
                    this.$t("Warning")
                );
            } else {
                this.product.code = result.code;
                this.product.quantity = 1;
                this.product.stock = result.qte_purchase;
                this.product.fix_stock = result.qte;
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

        //------------------------------------ Get Products By Warehouse -------------------------\\

        Get_Products_By_Warehouse(id) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get("get_Products_by_warehouse/" + id + "?stock=" + 0)
                .then((response) => {
                    this.products = response.data;
                    NProgress.done();
                })
                .catch((error) => {});
        },

        //----------------------------------------- Add product -------------------------\\
        add_product() {
            if (this.details.length > 0) {
                // this.Last_Detail_id();
                this.product.detail_id = this.details.length + 1;
            } else if (this.details.length === 0) {
                this.product.detail_id = 1;
            }

            // this.details.push(this.product);
            this.details.unshift(this.product);

            if (this.product.is_imei) {
                this.Modal_Updat_Detail(this.product);
            }
        },

        //-----------------------------------Verified QTY ------------------------------\\
        Verified_Qty(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == id) {
                    if (isNaN(detail.quantity)) {
                        this.details[i].quantity = 1;
                    }

                    this.Calcul_Total();
                    this.$forceUpdate();
                }
            }
        },

        //-----------------------------------increment QTY ------------------------------\\

        increment(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == detail.detail_id) {
                    this.details[i].quantity += 1; // Update quantity without post-increment
                    this.formatNumber(this.details[i].quantity, 2);
                    this.Calcul_Total();
                    this.$forceUpdate();
                    // break; // Break out of loop once the detail is found and updated
                }
            }
        },

        //-----------------------------------decrement QTY ------------------------------\\

        decrement(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == detail.detail_id) {
                    if (detail.quantity - 1 > 0) {
                        this.details[i].quantity -= 1; // Update quantity without post-decrement
                        this.formatNumber(this.details[i].quantity, 2);
                    }
                    this.Calcul_Total();
                    this.$forceUpdate();
                    // break; // Break out of loop once the detail is found and updated
                }
            }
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
                    this.details[i].quantity * (this.details[i].Net_cost + tax)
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
                this.total - this.purchase.discount
            );
            this.purchase.TaxNet = parseFloat(
                (total_without_discount * this.purchase.tax_rate) / 100
            );
            this.GrandTotal = parseFloat(
                total_without_discount +
                    this.purchase.TaxNet +
                    this.purchase.shipping
            );

            var grand_total = this.GrandTotal.toFixed(2);
            this.GrandTotal = parseFloat(grand_total);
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

        //---------- keyup OrderTax
        keyup_OrderTax() {
            if (isNaN(this.purchase.tax_rate)) {
                this.purchase.tax_rate = 0;
            } else if (this.purchase.tax_rate == "") {
                this.purchase.tax_rate = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        //---------- keyup Discount

        keyup_Discount() {
            if (isNaN(this.purchase.discount)) {
                this.purchase.discount = 0;
            } else if (this.purchase.discount == "") {
                this.purchase.discount = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        //---------- keyup Shipping

        keyup_Shipping() {
            if (isNaN(this.purchase.shipping)) {
                this.purchase.shipping = 0;
            } else if (this.purchase.shipping == "") {
                this.purchase.shipping = 0;
                this.Calcul_Total();
            } else {
                this.Calcul_Total();
            }
        },

        //-----------------------------------Verified Form Validation ------------------------------\\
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

        //--------------------------------- Create Purchase -------------------------\\
        Create_Purchase() {
            if (this.verifiedForm()) {
                this.SubmitProcessing = true;
                // Start the progress bar.

                // this.Update_Detail

                NProgress.start();
                NProgress.set(0.1);
                axios
                    .post("purchases", {
                        date: this.purchase.date,
                        supplier_id: this.purchase.supplier_id,
                        warehouse_id: this.purchase.warehouse_id,
                        statut: this.purchase.statut,
                        notes: this.purchase.notes,
                        customeBillNumber: this.purchase.customeBillNumber,
                        tax_rate: this.purchase.tax_rate
                            ? this.purchase.tax_rate
                            : 0,
                        TaxNet: this.purchase.TaxNet ? this.purchase.TaxNet : 0,
                        discount: this.purchase.discount
                            ? this.purchase.discount
                            : 0,
                        shipping: this.purchase.shipping
                            ? this.purchase.shipping
                            : 0,
                        generalCurrencyId: this.generalCurrencyId,

                        GrandTotal: this.GrandTotal,
                        details: this.details,
                    })
                    .then((response) => {
                        // Complete the animation of theprogress bar.
                        NProgress.done();

                        this.makeToast(
                            "success",
                            this.$t("Create.TitlePurchase"),
                            this.$t("Success")
                        );

                        this.SubmitProcessing = false;
                        this.$router.push({ name: "index_purchases" });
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
            }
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
                // this.currencies = response.data.currencies;
                this.product.discount = 0;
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
                this.product.DiscountNet = 0;
                this.product.discount_Method = "2";
                this.product.product_id = response.data.id;
                this.product.check_expiry_date = response.data.is_expire_date;
                this.product.name = response.data.name;
                this.product.Net_cost = response.data.Net_cost;
                this.product.Unit_cost = response.data.Unit_cost;
                this.product.taxe = response.data.tax_cost;
                this.product.tax_method = response.data.tax_method;
                this.product.tax_percent = response.data.tax_percent;
                this.product.unitPurchase = response.data.unitPurchase;
                this.product.fix_cost = response.data.fix_cost;
                this.product.purchase_unit_id = response.data.purchase_unit_id;
                this.product.is_imei = response.data.is_imei;
                this.product.imei_number = "";
                this.product.currentLocale = response.data.currentLocale;
                this.product.currency_id = response.data.currency_id;
                // this.product.is_expiry_date = response.data.is_expire_date;
                this.add_product();
                this.Calcul_Total();
            });
        },
        //------------- Submit Validation Create & Edit Provider
        Submit_Provider() {
            const providerNameValue =
                this.provider && typeof this.provider.name === "string"
                    ? this.provider.name.trim()
                    : "";
            this.provider.name = providerNameValue;
            const validationPromise = this.$refs.providerNameProvider
                ? this.$refs.providerNameProvider.validate(providerNameValue)
                : this.$refs.Create_Provider.validate();
            validationPromise.then((result) => {
                const success =
                    typeof result === "boolean"
                        ? result
                        : !!(result && result.valid);
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    if (!this.editmode) {
                        this.Create_Provider();
                    }
                }
            });
        },

        //---------------------------- Create Provider  -----------------------\\
        Create_Provider() {
            axios
                .post("providers", {
                    name: this.provider.name,
                    email: this.provider.email,
                    phone: this.provider.phone,
                    tax_number: this.provider.tax_number,
                    country: this.provider.country,
                    city: this.provider.city,
                    adresse: this.provider.adresse,
                })
                .then((response) => {
                    this.makeToast(
                        "success",
                        this.$t("Create.TitleSupplier"),
                        this.$t("Success")
                    );
                    this.$bvModal.hide("New_Provider");
                    this.reset_Form();
                    if (this.$refs.Create_Provider) {
                        this.$refs.Create_Provider.reset();
                    }
                    // this.Get_Suppliers_Without_Paginate();
                    this.GetElements();
                })
                .catch((error) => {
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                    this.SubmitProcessing = false;
                });
        },

        //--------------------------------- Reset Form -----------------------\\
        reset_Form() {
            this.provider = {
                id: "",
                name: "",
                phone: "",
                email: "",
                country: "",
                tax_number: "",
                city: "",
                adresse: "",
            };
        },

        //---------------------------------------Get Elements Purchase ------------------------------\\
        GetElements() {
            axios
                .get("purchases/create")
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
                                warehouse.id !== null &&
                                warehouse.id !== undefined &&
                                warehouse.id !== "" &&
                                warehouse.name.trim() !== ""
                        );

                    this.currencies = Array.isArray(data.currenices)
                        ? data.currenices
                        : [];
                    this.generalCurrencyId =
                        data.currency_id !== undefined &&
                        data.currency_id !== null
                            ? data.currency_id
                            : null;

                    this.currencies.forEach((currency, i) => {
                        if (currency.id === this.generalCurrencyId) {
                            this.totalCurrencyId = i; // Assign the index if currency is found
                        }
                    });
                    this.suppliers = Array.isArray(data.suppliers)
                        ? data.suppliers
                        : [];
                    this.warehouses = warehouses;
                    this.isLoading = false;
                    this.is_expiryDate =
                        data.is_expiryDate_set !== undefined &&
                        data.is_expiryDate_set !== null
                            ? data.is_expiryDate_set
                            : false;
                    this.$nextTick(() => {
                        this.syncCreatePurchaseValidationState();
                    });
                })
                .catch((response) => {
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },
        //------------------------------ Show Modal (create Provider) -------------------------------\\
        New_Provider() {
            this.reset_Form();
            this.editmode = false;
            if (this.$refs.Create_Provider) {
                this.$refs.Create_Provider.reset();
            }
            this.$bvModal.show("New_Provider");
        },
    },

    //-----------------------------  Created function-------------------
    created() {
        this.GetElements();
        jMoment.updateLocale("fa", {
            jMonths: [
                "حمل",
                "ثور",
                "جوزا",
                "سرطان",
                "اسد",
                "سنبله",
                "میزان",
                "عقرب",
                "قوس",
                "جدی",
                "دلو",
                "حوت",
            ],
            jMonthsShort: [
                "حمل",
                "ثور",
                "جوزا",
                "سرطان",
                "اسد",
                "سنبله",
                "میزان",
                "عقرب",
                "قوس",
                "جدی",
                "دلو",
                "حوت",
            ],
        });

        // this.changeLocale();
    },
    components: { DatePicker },
};
</script>

<style scoped>
.purchase-qty-btn.btn.btn-sm {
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
</style>

