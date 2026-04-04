<template>
    <div class="pos_page">
        <div
            class="container-fluid p-0 app-admin-wrap layout-sidebar-large clearfix"
            id="pos"
        >
            <div
                v-if="isLoading"
                class="loading_page spinner spinner-primary mr-3"
            ></div>
            <b-row v-if="!isLoading">
                <!-- Card Left Panel Details Sale-->
                <b-col md="7">
                    <b-card no-body class="card-order">
                        <div class="main-header">
                            <div class="logo">
                                <router-link to="/app/dashboard">
                                    <img
                                        :src="'/images/' + currentUser.logo"
                                        alt
                                        width="60"
                                        height="60"
                                    />
                                </router-link>
                            </div>
                            <div class="mx-auto"></div>

                            <div class="header-part-right">
                                <button
                                    class="btn btn-outline-secondary btn-sm mr-2"
                                    type="button"
                                    @click="$router.back()"
                                >
                                    <i class="i-Arrow-Left"></i>
                                    {{ $t("Previous") }}
                                </button>
                                <!-- <v-select
                                    :placeholder="$t('Choose_Currency')"
                                    v-model="selectedCurrency"
                                    class="mr-2"
                                    style="width: 200px"
                                    :options="
                                        currencies.map((currency) => ({
                                            label: currency.name,
                                            value: currency.id,
                                        }))
                                    "
                                    @input="handleChange"
                                ></v-select> -->
                                <!-- Full screen toggle -->
                                <i
                                    class="i-Full-Screen header-icon d-none d-sm-inline-block"
                                    @click="handleFullScreen"
                                ></i>
                                <!-- Grid menu Dropdown -->

                                <div class="dropdown">
                                    <b-dropdown
                                        id="dropdown"
                                        text="Dropdown Button"
                                        class="m-md-2"
                                        toggle-class="text-decoration-none"
                                        no-caret
                                        right
                                        variant="link"
                                    >
                                        <template v-slot:button-content>
                                            <i
                                                class="i-Globe text-muted header-icon"
                                                role="button"
                                                id="dropdownMenuButton"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false"
                                            ></i>
                                        </template>
                                        <vue-perfect-scrollbar
                                            :settings="{
                                                suppressScrollX: true,
                                                wheelPropagation: false,
                                            }"
                                            ref="myData"
                                            class="dropdown-menu-left rtl-ps-none notification-dropdown ps scroll"
                                        >
                                            <div class="menu-icon-grid pos-lang-grid">
                                                <a @click="SetLocal('en')">
                                                    English
                                                </a>
                                                <a @click="SetLocal('fa')">
                                                    Dari
                                                </a>
                                                <a @click="SetLocal('pa')">
                                                    Pashto
                                                </a>
                                            </div>
                                        </vue-perfect-scrollbar>
                                    </b-dropdown>
                                </div>

                                <!-- User avatar dropdown -->
                                <div class="dropdown">
                                    <b-dropdown
                                        id="dropdown-1"
                                        text="Dropdown Button"
                                        class="m-md-2 user col align-self-end"
                                        toggle-class="text-decoration-none"
                                        no-caret
                                        variant="link"
                                        right
                                    >
                                        <template v-slot:button-content>
                                            <img
                                                :src="
                                                    '/images/avatar/' +
                                                    currentUser.avatar
                                                "
                                                id="userDropdown"
                                                alt
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false"
                                            />
                                        </template>

                                        <div
                                            class="dropdown-menu-left"
                                            aria-labelledby="userDropdown"
                                        >
                                            <div class="dropdown-header">
                                                <i class="i-Lock-User mr-1"></i>
                                                <span>{{
                                                    currentUser.username
                                                }}</span>
                                            </div>
                                            <router-link
                                                to="/app/profile"
                                                class="dropdown-item"
                                                >{{ $t("profil") }}</router-link
                                            >
                                            <router-link
                                                v-if="
                                                    currentUserPermissions &&
                                                    currentUserPermissions.includes(
                                                        'setting_system'
                                                    )
                                                "
                                                to="/app/settings/System_settings"
                                                class="dropdown-item"
                                                >{{
                                                    $t("Settings")
                                                }}</router-link
                                            >
                                            <a
                                                class="dropdown-item"
                                                href="#"
                                                @click.prevent="logoutUser"
                                                >{{ $t("logout") }}</a
                                            >
                                        </div>
                                    </b-dropdown>
                                </div>
                            </div>
                        </div>
                        <validation-observer ref="create_pos">
                            <b-form @submit.prevent="Submit_Pos">
                                <b-card-body>
                                    <b-row>
                                        <!-- Customer -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider
                                                name="Customer"
                                                :rules="{ required: true }"
                                                v-slot="{
                                                    valid,
                                                    errors,
                                                }"
                                            >
                                                <b-input-group
                                                    class="input-customer"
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
                                                        v-model="sale.client_id"
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :placeholder="
                                                            $t(
                                                                'Choose_Customer'
                                                            )
                                                        "
                                                        class="w-100"
                                                        :options="
                                                            clients.map(
                                                                (clients) => ({
                                                                    label: clients.name,
                                                                    value: clients.id,
                                                                })
                                                            )
                                                        "
                                                    />
                                                    <b-input-group-append>
                                                        <b-button
                                                            variant="primary"
                                                            @click="
                                                                New_Client()
                                                            "
                                                        >
                                                            <span>
                                                                <i
                                                                    class="i-Add-User"
                                                                ></i>
                                                            </span>
                                                        </b-button>
                                                    </b-input-group-append>
                                                </b-input-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- warehouse -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider
                                                name="warehouse"
                                                :rules="{ required: true }"
                                                v-slot="{
                                                    valid,
                                                    errors,
                                                }"
                                            >
                                                <b-form-group
                                                    class="mt-2"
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
                                                        :disabled="
                                                            details.length > 0
                                                        "
                                                        @input="
                                                            Selected_Warehouse
                                                        "
                                                        v-model="
                                                            sale.warehouse_id
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :placeholder="
                                                            $t(
                                                                'Choose_Warehouse'
                                                            )
                                                        "
                                                        :options="
                                                            warehouses.map(
                                                                (
                                                                    warehouses
                                                                ) => ({
                                                                    label: warehouses.name,
                                                                    value: warehouses.id,
                                                                })
                                                            )
                                                        "
                                                    />
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Details Product  -->
                                        <b-col md="12" class="mt-2">
                                            <div class="pos-detail">
                                                <div class="table-responsive">
                                                    <table
                                                        class="table table-striped"
                                                    >
                                                        <thead>
                                                            <tr>
                                                                <th scope="col">
                                                                    {{
                                                                        $t(
                                                                            "ProductName"
                                                                        )
                                                                    }}
                                                                </th>
                                                                <th
                                                                    scope="col"
                                                                    class="text-center"
                                                                >
                                                                    {{
                                                                        $t(
                                                                            "Price"
                                                                        )
                                                                    }}
                                                                </th>
                                                                <th
                                                                    scope="col"
                                                                    class="text-center"
                                                                >
                                                                    {{
                                                                        $t(
                                                                            "Qty"
                                                                        )
                                                                    }}
                                                                </th>
                                                                <th
                                                                    scope="col"
                                                                    class="text-center"
                                                                >
                                                                    {{
                                                                        $t(
                                                                            "SelectUnit"
                                                                        )
                                                                    }}
                                                                </th>

                                                                <th
                                                                    scope="col"
                                                                    class="text-center"
                                                                >
                                                                    {{
                                                                        $t(
                                                                            "SubTotal"
                                                                        )
                                                                    }}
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
                                                            <tr
                                                                v-if="
                                                                    details.length <=
                                                                    0
                                                                "
                                                            >
                                                                <td colspan="5">
                                                                    {{
                                                                        $t(
                                                                            "NodataAvailable"
                                                                        )
                                                                    }}
                                                                </td>
                                                            </tr>
                                                            <tr
                                                                v-for="(
                                                                    detail,
                                                                    index
                                                                ) in details"
                                                                :key="index"
                                                            >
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
                                                                    <div class="pos-avg-label">
                                                                        <span>{{ $t("ProductAverageCost") }}:</span>
                                                                        <span>
                                                                            {{ formatNumber(detail.average_cost || 0, 2) }}
                                                                            {{ getCurrencyCode(detail.currentIndex) }}
                                                                        </span>
                                                                    </div>
                                                                    <div class="pos-avg-label">
                                                                        <span>{{ $t("AveragePrice") }}:</span>
                                                                        <span>
                                                                            {{ formatNumber(detail.average_price || 0, 2) }}
                                                                            {{ getCurrencyCode(detail.currentIndex) }}
                                                                        </span>
                                                                    </div>
                                                                    <!-- <i @click="Modal_Updat_Detail(detail)" class="i-Edit"></i> -->
                                                                </td>
                                                                <!-- <td
                                                                    style="
                                                                        display: flex;
                                                                        align-items: center;
                                                                    "
                                                                >
                                                                    {{
                                                                        currentUser.currency
                                                                    }}

                                                                    <b-input-group
                                                                        style="
                                                                            width: 90px;
                                                                            margin-left: 5px;
                                                                        "
                                                                    >
                                                                        <input
                                                                            type="text"
                                                                            class="form-control"
                                                                            v-model="
                                                                                detail.Net_price
                                                                            "
                                                                            @keyup="
                                                                                inputSale
                                                                            "
                                                                        />
                                                                    </b-input-group>
                                                                </td> -->

                                                                <td>
                                                                    <fieldset
                                                                        class="form-group"
                                                                        id="__BVID__175"
                                                                        style="
                                                                            width: 140px;
                                                                        "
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

                                                                <!-- {{ formatNumber(detail.Total_price, 2) }}</td> -->
                                                                <td>
                                                                    <div
                                                                        class="quantity"
                                                                    >
                                                                        <b-input-group>
                                                                            <b-input-group-prepend>
                                                                                <span
                                                                                    class="btn btn-primary btn-sm pos-qty-btn"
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

                                                                            <b-input-group-append>
                                                                                <span
                                                                                    class="btn btn-primary btn-sm pos-qty-btn"
                                                                                    @click="
                                                                                        increment(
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
                                                                    <!-- Unit Sale -->
                                                                    <validation-provider
                                                                        name="Unit Sale"
                                                                        :rules="{
                                                                            required: true,
                                                                        }"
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
                                                                                        handleChangeUnit(
                                                                                            detail.currentUnits,
                                                                                            detail.detail_id,
                                                                                            $event
                                                                                        )
                                                                                "
                                                                                :clearable="
                                                                                    false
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
                                                                </td>
                                                                <td
                                                                    class="text-center"
                                                                >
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
                                                                    <a
                                                                        @click="
                                                                            delete_Product_Detail(
                                                                                detail.detail_id
                                                                            )
                                                                        "
                                                                        title="Delete"
                                                                    >
                                                                        <i
                                                                            class="i-Close-Window text-25 text-danger"
                                                                        ></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </b-col>
                                    </b-row>

                                    <!-- Calcul Grand Total -->
                                    <div class="footer_panel">
                                        <b-row>
                                            <b-col md="12">
                                                <div
                                                    class="grandtotal"
                                                    style="
                                                        display: flex;
                                                        justify-content: center;
                                                    "
                                                >
                                                    <span
                                                        >{{
                                                            $t("Total_Payable")
                                                        }}
                                                        :
                                                    </span>
                                                    <span style="display: flex">
                                                        <button
                                                            type="button"
                                                            class="input-group-text bv-no-focus-ring pos-currency-btn"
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
                                                        </button>

                                                        <span>
                                                            {{
                                                                GrandTotal.toFixed(
                                                                    2
                                                                )
                                                            }}</span
                                                        >
                                                    </span>
                                                </div>
                                            </b-col>

                                            <!-- Order Tax  -->
                                            <b-col lg="3" md="3" sm="12">
                                                <validation-provider
                                                    name="Order Tax"
                                                    :rules="{
                                                        regex: /^\d*\.?\d*$/,
                                                    }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="$t('Tax')"
                                                        append="%"
                                                    >
                                                        <b-input-group
                                                            append="%"
                                                        >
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
                                                                @keyup="
                                                                    keyup_OrderTax()
                                                                "
                                                            ></b-form-input>
                                                        </b-input-group>
                                                        <b-form-invalid-feedback
                                                            id="OrderTax-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- Discount -->
                                            <b-col lg="3" md="3" sm="12">
                                                <validation-provider
                                                    name="Discount"
                                                    :rules="{
                                                        regex: /^\d*\.?\d*$/,
                                                    }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="$t('Discount')"
                                                        append="%"
                                                    >
                                                        <b-input-group
                                                            :append="
                                                                currencies[
                                                                    totalCurrencyId
                                                                ]?.code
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
                                                                @keyup="
                                                                    keyup_Discount()
                                                                "
                                                            ></b-form-input>
                                                        </b-input-group>
                                                        <b-form-invalid-feedback
                                                            id="Discount-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- Shipping  -->
                                            <b-col lg="3" md="3" sm="12">
                                                <validation-provider
                                                    name="Shipping"
                                                    :rules="{
                                                        regex: /^\d*\.?\d*$/,
                                                    }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="$t('Shipping')"
                                                    >
                                                        <b-input-group
                                                            :append="
                                                                currencies[
                                                                    totalCurrencyId
                                                                ]?.code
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
                                                                @keyup="
                                                                    keyup_Shipping()
                                                                "
                                                            ></b-form-input>
                                                        </b-input-group>

                                                        <b-form-invalid-feedback
                                                            id="Shipping-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- custom bill number  -->
                                            <b-col
                                                lg="3"
                                                md="3"
                                                sm="12"
                                                class="mb-3"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('CustomBillNumber')
                                                    "
                                                >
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

                                            <b-col md="6" sm="12">
                                                <b-button
                                                    @click="Reset_Pos()"
                                                    variant="danger ripple btn-rounded btn-block mt-1"
                                                >
                                                    <i class="i-Power-2"></i>
                                                    {{ $t("Reset") }}
                                                </b-button>
                                            </b-col>
                                            <b-col md="6" sm="12">
                                                <b-button
                                                    type="submit"
                                                    variant="success ripple mt-1 btn-rounded btn-block"
                                                >
                                                    <i class="i-Checkout"></i>
                                                    {{ $t("payNow") }}
                                                </b-button>
                                            </b-col>
                                        </b-row>
                                    </div>
                                </b-card-body>
                            </b-form>
                        </validation-observer>

                        <!-- Update Detail Product -->
                        <validation-observer ref="Update_Detail">
                            <b-modal
                                hide-footer
                                size="lg"
                                id="form_Update_Detail"
                                :title="detail.name"
                                @shown="resetUpdateDetailValidation"
                                @hidden="resetUpdateDetailValidation"
                            >
                                <b-form
                                    :key="detailModalKey"
                                    @submit.prevent="submit_Update_Detail"
                                    @keydown.enter.prevent
                                    novalidate
                                >
                                    <b-row>
                                        <!-- Unit Price -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Product Price"
                                                :rules="{}"
                                                v-slot="validationContext"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('ProductPrice') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                    id="Price-input"
                                                >
                                                    <b-form-input
                                                        label="Product Price"
                                                        v-model="
                                                            detail.Unit_price
                                                        "
                                                        :state="
                                                            getUpdateDetailValidationState(
                                                                validationContext
                                                            )
                                                        "
                                                        aria-describedby="Price-feedback"
                                                    ></b-form-input>
                                                    <b-form-invalid-feedback
                                                        id="Price-feedback"
                                                        v-if="
                                                            showUpdateDetailError(
                                                                validationContext
                                                            )
                                                        "
                                                        >{{
                                                            validationContext
                                                                .errors[0]
                                                        }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Tax Method -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Tax Method"
                                                :rules="{}"
                                                v-slot="{
                                                    valid,
                                                    dirty,
                                                    errors,
                                                }"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('TaxMethod') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                >
                                                    <v-select
                                                        :class="{
                                                            'is-invalid':
                                                                showUpdateDetailSelectError(
                                                                    errors,
                                                                    dirty
                                                                ),
                                                        }"
                                                        :state="
                                                            getUpdateDetailSelectState(
                                                                {
                                                                    valid,
                                                                    errors,
                                                                    dirty,
                                                                }
                                                            )
                                                        "
                                                        v-model="
                                                            detail.tax_method
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :placeholder="
                                                            $t('Choose_Method')
                                                        "
                                                        :options="[
                                                            {
                                                                label: 'Exclusive',
                                                                value: '1',
                                                            },
                                                            {
                                                                label: 'Inclusive',
                                                                value: '2',
                                                            },
                                                        ]"
                                                    ></v-select>
                                                    <b-form-invalid-feedback
                                                        v-if="
                                                            showUpdateDetailSelectError(
                                                                errors,
                                                                dirty
                                                            )
                                                        "
                                                        >{{
                                                        errors[0]
                                                    }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Tax -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Tax"
                                                :rules="{}"
                                                v-slot="validationContext"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('Tax') + ' ' + '*'
                                                    "
                                                >
                                                    <b-input-group append="%">
                                                        <b-form-input
                                                            label="Tax"
                                                            v-model="
                                                                detail.tax_percent
                                                            "
                                                            :state="
                                                                getUpdateDetailValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            aria-describedby="Tax-feedback"
                                                        ></b-form-input>
                                                    </b-input-group>
                                                    <b-form-invalid-feedback
                                                        id="Tax-feedback"
                                                        v-if="
                                                            showUpdateDetailError(
                                                                validationContext
                                                            )
                                                        "
                                                        >{{
                                                            validationContext
                                                                .errors[0]
                                                        }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Discount Method -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Discount Method"
                                                :rules="{}"
                                                v-slot="{
                                                    valid,
                                                    dirty,
                                                    errors,
                                                }"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('Discount_Method') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                >
                                                    <v-select
                                                        v-model="
                                                            detail.discount_Method
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :placeholder="
                                                            $t('Choose_Method')
                                                        "
                                                        :class="{
                                                            'is-invalid':
                                                                showUpdateDetailSelectError(
                                                                    errors,
                                                                    dirty
                                                                ),
                                                        }"
                                                        :state="
                                                            getUpdateDetailSelectState(
                                                                {
                                                                    valid,
                                                                    errors,
                                                                    dirty,
                                                                }
                                                            )
                                                        "
                                                        :options="[
                                                            {
                                                                label: 'Percent %',
                                                                value: '1',
                                                            },
                                                            {
                                                                label: 'Fixed',
                                                                value: '2',
                                                            },
                                                        ]"
                                                    ></v-select>
                                                    <b-form-invalid-feedback
                                                        v-if="
                                                            showUpdateDetailSelectError(
                                                                errors,
                                                                dirty
                                                            )
                                                        "
                                                        >{{
                                                        errors[0]
                                                    }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Discount Rate -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Discount Rate"
                                                :rules="{}"
                                                v-slot="validationContext"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('Discount') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                >
                                                    <b-form-input
                                                        label="Discount"
                                                        v-model="
                                                            detail.discount
                                                        "
                                                        :state="
                                                            getUpdateDetailValidationState(
                                                                validationContext
                                                            )
                                                        "
                                                        aria-describedby="Discount-feedback"
                                                    ></b-form-input>
                                                    <b-form-invalid-feedback
                                                        id="Discount-feedback"
                                                        v-if="
                                                            showUpdateDetailError(
                                                                validationContext
                                                            )
                                                        "
                                                        >{{
                                                            validationContext
                                                                .errors[0]
                                                        }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Unit Sale -->
                                        <b-col lg="6" md="6" sm="12">
                                            <validation-provider
                                                name="Unit Sale"
                                                :rules="{}"
                                                v-slot="{
                                                    valid,
                                                    dirty,
                                                    errors,
                                                }"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('UnitSale') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                >
                                                    <v-select
                                                        :class="{
                                                            'is-invalid':
                                                                showUpdateDetailSelectError(
                                                                    errors,
                                                                    dirty
                                                                ),
                                                        }"
                                                        :state="
                                                            getUpdateDetailSelectState(
                                                                {
                                                                    valid,
                                                                    errors,
                                                                    dirty,
                                                                }
                                                            )
                                                        "
                                                        v-model="
                                                            detail.sale_unit_id
                                                        "
                                                        :placeholder="
                                                            $t(
                                                                'Choose_Unit_Sale'
                                                            )
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :options="
                                                            units.map(
                                                                (units) => ({
                                                                    label: units.name,
                                                                    value: units.id,
                                                                })
                                                            )
                                                        "
                                                    />
                                                    <b-form-invalid-feedback
                                                        v-if="
                                                            showUpdateDetailSelectError(
                                                                errors,
                                                                dirty
                                                            )
                                                        "
                                                        >{{
                                                        errors[0]
                                                    }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Imei or serial numbers -->
                                        <b-col
                                            lg="12"
                                            md="12"
                                            sm="12"
                                            v-show="detail.is_imei"
                                        >
                                            <b-form-group
                                                :label="

                                                    $t(
                                                        'Add_product_IMEI_Serial_number'
                                                    )
                                                "
                                            >
                                                <b-form-input
                                                    label="Add_product_IMEI_Serial_number"
                                                    v-model="detail.imei_number"
                                                    :placeholder="
                                                        $t(
                                                            'Add_product_IMEI_Serial_number'
                                                        )
                                                    "
                                                ></b-form-input>
                                            </b-form-group>
                                        </b-col>

                                        <b-col md="12">
                                            <b-form-group>
                                                <b-button
                                                    variant="primary"
                                                    type="submit"
                                                    >{{
                                                        $t("submit")
                                                    }}</b-button
                                                >
                                            </b-form-group>
                                        </b-col>
                                    </b-row>
                                </b-form>
                            </b-modal>
                        </validation-observer>
                    </b-card>
                </b-col>

                <!-- Card right Of Products -->
                <b-col md="5">
                    <b-card class="list-grid">
                        <b-row>
                            <b-col md="6">
                                <button
                                    v-b-toggle.sidebar-category
                                    class="btn btn-outline-info mt-1 btn-block"
                                >
                                    <i class="i-Two-Windows"></i>
                                    {{ $t("ListofCategory") }}
                                </button>
                            </b-col>
                            <b-col md="6">
                                <button
                                    v-b-toggle.sidebar-brand
                                    class="btn btn-outline-info mt-1 btn-block"
                                >
                                    <i class="i-Library"></i>
                                    {{ $t("ListofBrand") }}
                                </button>
                            </b-col>

                            <!-- Product -->
                            <b-col md="12" class="mt-2 mb-2">
                                <div id="autocomplete" class="autocomplete">
                                    <input
                                        :placeholder="
                                            $t(
                                                'Scan_Search_Product_by_Code_Name'
                                            )
                                        "
                                        @input="
                                            (e) =>
                                                (search_input = e.target.value)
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
                                            {{ getResultValue(product_fil) }}
                                        </li>
                                    </ul>
                                </div>
                            </b-col>

                            <div
                                class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"
                            >
                                <div
                                    @click="
                                        Check_Product_Exist(product, product.id)
                                    "
                                    v-for="product in products"
                                    class="card o-hidden bd-highlight m-1"
                                >
                                    <div class="list-thumb d-flex">
                                        <img
                                            alt
                                            :src="
                                                '/images/products/' +
                                                product.image
                                            "
                                        />
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"
                                        >
                                            <div
                                                class="w-40 w-sm-100 item-title"
                                            >
                                                {{ product.name }}
                                            </div>
                                            <p
                                                class="text-muted text-small w-15 w-sm-100 mb-2"
                                            >
                                                {{ product.code }}
                                            </p>

                                            <span
                                                class="badge badge-primary w-15 w-sm-100 mb-2"
                                                >
                                                {{ product.currency }}
                                                <!-- formatNumber( -->
                                                {{ product.Net_price }}</span
                                            >
                                            <!-- 2
                                        ) -->
                                            <p
                                                class="m-0 text-muted text-small w-15 w-sm-100 d-none d-lg-block item-badges"
                                            >
                                                <span class="badge badge-info"
                                                    >{{
                                                        formatNumber(
                                                            product.qte_sale,
                                                            2
                                                        )
                                                    }}
                                                    {{ product.unitSale }}</span
                                                >
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>
                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination
                                    @change="Product_onPageChanged"
                                    :total-rows="product_totalRows"
                                    :per-page="product_perPage"
                                    v-model="product_currentPage"
                                    class="my-0 gull-pagination align-items-center"
                                    align="center"
                                   
                                >
                                    <template v-slot:prev-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    </template>
                                    <template v-slot:next-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                    </template>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </b-card>
                </b-col>

                <!-- Sidebar Brand -->
                <b-sidebar
                    id="sidebar-brand"
                    :title="$t('ListofBrand')"
                    bg-variant="white"
                    right
                    shadow
                >
                    <div class="px-3 py-2">
                        <b-row>
                            <div
                                class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"
                            >
                                <div
                                    @click="GetAllBrands()"
                                    :class="{ 'brand-Active': brand_id == '' }"
                                    class="card o-hidden bd-highlight m-1"
                                >
                                    <div class="list-thumb d-flex">
                                        <img
                                            alt
                                            :src="'/images/no-image.png'"
                                        />
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"
                                        >
                                            <div class="item-title">
                                                {{ $t("All_Brand") }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="card o-hidden bd-highlight m-1"
                                    v-for="brand in paginated_Brands"
                                    :key="brand.id"
                                    @click="Products_by_Brands(brand.id)"
                                    :class="{
                                        'brand-Active': brand.id === brand_id,
                                    }"
                                >
                                    <img
                                        alt
                                        :src="'/images/brands/' + brand.image"
                                    />
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"
                                        >
                                            <div class="item-title">
                                                {{ brand.name }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination
                                    @change="BrandonPageChanged"
                                    :total-rows="brand_totalRows"
                                    :per-page="brand_perPage"
                                    v-model="brand_currentPage"
                                    class="my-0 gull-pagination align-items-center"
                                    align="center"
                                  
                                >
                                    <template v-slot:prev-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    </template>
                                    <template v-slot:next-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                    </template>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                <!-- Sidebar category -->
                <b-sidebar
                    id="sidebar-category"
                    :title="$t('ListofCategory')"
                    bg-variant="white"
                    right
                    shadow
                >
                    <div class="px-3 py-2">
                        <b-row>
                            <div
                                class="col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"
                            >
                                <div
                                    @click="getAllCategory()"
                                    :class="{
                                        'brand-Active': category_id == '',
                                    }"
                                    class="card o-hidden bd-highlight m-1"
                                >
                                    <div class="list-thumb d-flex">
                                        <img
                                            alt
                                            :src="'/images/no-image.png'"
                                        />
                                    </div>
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"
                                        >
                                            <div class="item-title">
                                                {{ $t("All_Category") }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="card o-hidden bd-highlight m-1"
                                    v-for="category in paginated_Category"
                                    :key="category.id"
                                    @click="Products_by_Category(category.id)"
                                    :class="{
                                        'brand-Active':
                                            category.id === category_id,
                                    }"
                                >
                                    <img alt :src="'/images/no-image.png'" />
                                    <div class="flex-grow-1 d-bock">
                                        <div
                                            class="card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"
                                        >
                                            <div class="item-title">
                                                {{ category.name }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </b-row>

                        <b-row>
                            <b-col md="12" class="mt-4">
                                <b-pagination
                                    @change="Category_onPageChanged"
                                    :total-rows="category_totalRows"
                                    :per-page="category_perPage"
                                    v-model="category_currentPage"
                                    class="my-0 gull-pagination align-items-center"
                                    align="center"
                                   
                                >
                                    <template v-slot:prev-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Left text-40"></i>
                                    </p>
                                    </template>
                                    <template v-slot:next-text>
                                    <p class="list-arrow m-0">
                                        <i class="i-Arrow-Right text-40"></i>
                                    </p>
                                    </template>
                                </b-pagination>
                            </b-col>
                        </b-row>
                    </div>
                </b-sidebar>

                 <!-- bill start here -->
        <b-modal v-if="bill_type == 2" hide-footer class="bill-modal" scrollable id="Show_invoice"
            :title="$t('Invoice_POS')">

                <div  id="invoice-POS" style="font-family: Calibri">
                <div style="padding: 0 20px;">
                    <div style="
      display: flex;
      justify-content: space-between;
      align-items: center;">
                        <div>
                            <h1 style="
         font-size: 50px;
                                            font-weight: 800;
                                            line-height: 40.19px;">
                                            {{ invoice_pos.setting.CompanyName }}
                                        </h1>
                            <p style="
      font-size: 28px;
                                            font-weight: 800;
                                            line-height: 20.06px;">
      {{ invoice_pos.setting.footer }}</p>
                        </div>
                        <img class="logo" width="140px" :src="'/images/' + invoice_pos.setting.logo" alt="">
                    </div>
                    <hr style="
                                    height: 2px;
                                    background: #353535;
                                    margin-top: 0px;
                                " />
                    <div style="
      display: flex;
      justify-content: space-between;
      width: 68%;
      margin:0px;">
                        <p>Phone Number: <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 0px;
                                        ">{{ invoice_pos.setting.CompanyPhone }}</span></p>
                        <p>Address: <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 0px;
                                        ">
                                {{ invoice_pos.setting.CompanyAdress }}</span></p>
                    </div>

                    <div style="
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 0px;">
                                            <p style="
                        font-size: 14px;
                        font-weight: 400;
                        line-height: 27.6px;"">Customer: <span style=" font-weight: 700;">{{
                                invoice_pos.sale.client_name
                            }}</span></p>
                        <p style=" font-size: 14px; font-weight: 400; line-height: 27.6px;"">Invoice No: <span style="
                            font-weight: 700;">
                            {{ invoice_pos.sale.Ref }}</span> </p>
                        <p style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;"">Date: <span style=" font-weight: 700;">{{ invoice_pos.sale.date }}</span></p>
                    </div>

                    <table style="
                                    width: 100%;
                                    text-align: center;
                                    margin-bottom: 12px;
                                    border: 1px solid black;
                                    border-collapse: collapse;
                                    border-radius: 10px;
                                    padding: 6px;
                                ">
                        <thead>
                            <tr  >
                            <th style=" font-size: 14px; font-weight: 700; line-height: 27.6px; border: 1px solid black; border-collapse:
        collapse; border-radius: 10px; padding: 8px;">No.</th>
                            <th style="
      font-size: 14px;
      font-weight: 700;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">Product Description</th>
                            <th style="
      font-size: 14px;
      font-weight: 700;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">QTY</th>
                            <th style="
      font-size: 14px;
      font-weight: 700;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">Unit</th>
                            <th style="
      font-size: 14px;
      font-weight: 700;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">Price</th>
                            <th style="
      font-size: 14px;
      font-weight: 700;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">Sub Total</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(
                                    detail_invoice, index
                                ) in invoice_pos.details" :key="index">
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ index + 1 }}</td>
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ detail_invoice.name }}  <br
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                            />
                                            <span
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                                >{{ $t("IMEI_SN") }} :
                                                {{
                                                    detail_invoice.imei_number
                                                }}</span
                                            ></td>
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ detail_invoice.quantity }}</td>
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ detail_invoice.unit_sale }}</td>
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ detail_invoice.total / detail_invoice.quantity }}
                                {{
                                                getCurrencyCode(detail_invoice.currentIndex)
                                            }}</td>
                            <td style="
      font-size: 14px;
      font-weight: 400;
      line-height: 27.6px;
      border: 1px solid black;
      border-collapse: collapse;
      border-radius: 10px;
      padding: 8px;">{{ detail_invoice.total }}
                                 {{
                                                getCurrencyCode(detail_invoice.currentIndex)
                                            }}</td>
                            </tr>
                        </tbody>

                        <tfoot>
                            <tr>
                            <td colspan="5">
                                <p>Grand Total : <span style="
      font-size: 16px;
      font-weight: 400;
      line-height: 18.4px;">{{ saleAmountsTotal }}</span> </p>
                            </td>
                            <td style="font-weight: 700; border:1px solid black">{{

invoice_pos.sale.GrandTotal

}}
{{ currencies[totalCurrencyId]?.code }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    <p>Note: the sold product can not be returned</p>
                </div>
            </div>

            <button @click="print_pos()" class="btn btn-outline-primary">
                <i class="i-Billing"></i>
                {{ $t("print") }}
            </button>
        </b-modal>

                <!-- bill start here -->
                <b-modal v-if="bill_type == 3" hide-footer class="bill-modal" scrollable id="Show_invoice"
            :title="$t('Invoice_POS')">

            <div  id="invoice-POS" style="font-family: Calibri">
                <div style="padding: 0 20px">
                    <div style="
                                    display: flex;
                                    justify-content: space-between;
                                    align-items: center;
                                ">
                        <img class="logo" width="140px" :src="'/images/' + invoice_pos.setting.logo" alt="" />
                        <div>
                            <h1 style="
                                            font-size: 50px;
                                            font-weight: 800;
                                            line-height: 40.19px;
                                            text-align: right;
                                        ">

                                {{ invoice_pos.setting.CompanyName }}
                            </h1>
                            <p style="
                                            font-size: 28px;
                                            font-weight: 800;
                                            line-height: 20.06px;
                                            text-align: left;
                                        ">

                                {{ invoice_pos.setting.footer }}
                            </p>
                        </div>
                    </div>
                    <hr style="
                                    height: 2px;
                                    background: #353535;
                                    margin-top: 0px;
                                " />
                    <div style="
                                    display: flex;
                                    justify-content: flex-end;
                                    gap: 100px;
                                    margin: 0px;
                                ">
                        <p style="
                                        font-size: 14px;
                                        font-weight: 400;
                                        line-height: 0px;
                                        text-align: right;
                                    ">
                            ادرس:
                            <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 0px;
                                        ">
                                {{ invoice_pos.setting.CompanyAdress }}
                            </span>
                        </p>
                        <p style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 0px;
                                        ">
                            <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 0px;
                                        ">
                                {{ invoice_pos.setting.CompanyPhone }}
                            </span>
                            :شماره تماس
                        </p>
                    </div>

                    <div style="
                                margin-top:10px;
                                    display: flex;
                                    justify-content: space-between;
                                    flex-direction: row-reverse;
                                    margin-bottom: 0px;
                                ">
                        <p style="
                                        font-size: 14px;
                                        font-weight: 400;
                                        line-height: 29.3px;
                                        text-align: right;
                                    ">
                            اسم مشتری:
                            <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 29.3px;
                                        ">
                                {{
            invoice_pos.sale.client_name
        }}
                            </span>
                        </p>
                        <p style="
                                        font-size: 14px;
                                        font-weight: 400;
                                        line-height: 29.3px;
                                        text-align: right;
                                    ">
                            <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 29.3px;
                                        ">
                                {{ invoice_pos.sale.Ref }}
                            </span>
                            :نمبر بیل
                        </p>
                        <p style="
                                        font-size: 14px;
                                        font-weight: 400;
                                        line-height: 29.3px;
                                        text-align: right;
                                    ">
                            <span style="
                                            font-size: 14px;
                                            font-weight: bold;
                                            line-height: 29.3px;
                                        ">
                                {{ invoice_pos.sale.date }}
                            </span>
                            :تاریخ
                        </p>
                    </div>

                    <table dir="rtl" style="
                                    width: 100%;
                                    text-align: center;
                                    margin-bottom: 12px;
                                    border: 1px solid black;
                                    border-collapse: collapse;
                                    border-radius: 10px;
                                    padding: 6px;
                                ">
                        <thead>
                            <tr>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                شماره
                            </th>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                نام محصول
                            </th>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                تعداد
                            </th>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                واحد
                            </th>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                قیمت
                            </th>
                            <th style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-size: 14px;
                                            font-weight: 700;
                                            line-height: 29.3px;
                                        ">
                                مجموعه
                            </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(
                                    detail_invoice, index
                                ) in invoice_pos.details" :key="index">
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ index + 1 }}
                            </td>
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ detail_invoice.name }}
                                <br
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                            />
                                            <span
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                                >{{ $t("IMEI_SN") }} :
                                                {{
                                                    detail_invoice.imei_number
                                                }}</span
                                            >
                            </td>
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ detail_invoice.quantity }}
                            </td>
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ detail_invoice.unit_sale }}
                            </td>
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ detail_invoice.total / detail_invoice.quantity }}
                                {{
                                                getCurrencyCode(detail_invoice.currentIndex)
                                            }}
                            </td>
                            <td style="
                                            border: 1px solid black;
                                            border-collapse: collapse;
                                            border-radius: 10px;
                                            padding: 6px;
                                            font-family: Arial;
                                            font-size: 14px;
                                            font-weight: 400;
                                            line-height: 20px;
                                        ">
                                {{ detail_invoice.total }}
                                {{
                                                getCurrencyCode(detail_invoice.currentIndex)
                                            }}
                            </td>
                            </tr>

                        </tbody>

                        <tfoot>
                            <tr>
                            <td colspan="5">
                                مجموعه:
                                <span style="
                                                /* font-size: 14px; */
                                                font-size: 14px;
                                                font-weight: 400;
                                                padding: 6px;
                                                line-height: 20px;
                                            ">
                                    {{ saleAmountsTotal }}
                                </span>
                            </td>
                            <td style="
                                            font-weight: 700;
                                            border: 1px solid black;
                                            line-height: 19.53px;
                                        ">
                                {{

            invoice_pos.sale.GrandTotal

        }}
                                {{ currencies[totalCurrencyId]?.code }}
                            </td>
                            </tr>
                        </tfoot>
                    </table>
                    <p style="
                                    /* font-size: 14px; */
                                    font-size: 14px;
                                    font-weight: 400;
                                    line-height: 10px;
                                " dir="rtl">
                        نوت: جنس فروخته شده واپس گرفته نمیشود. بل هذا
                        بیدون مهر و امضا مدار اعتبار نیست.
                    </p>
                </div>
            </div>


            <button @click="print_pos()" class="btn btn-outline-primary">
                <i class="i-Billing"></i>
                {{ $t("print") }}
            </button>
        </b-modal>

                <!-- <img :src="'/images/' + currentUser.logo" alt width="60" height="60"> -->
                <b-modal
                    v-if="bill_type == 1"
                    hide-footer
                    class="bill-modal"
                    scrollable
                    id="Show_invoice"
                    :title="$t('Invoice_POS')"
                >
                    <div id="invoice-POS" class="main-container">
                        <template v-if="headerImageURL">
                            <div class="custom-header" v-if="headerImageURL">
                                <img
                                    :src="headerImageURL"
                                    class="header-image"
                                />
                            </div>
                            <br />
                        </template>
                        <template v-else>
                            <div class="header">
                                <img
                                    :src="'/images/' + invoice_pos.setting.logo"
                                    width="60"
                                    id="logo"
                                />
                                <div class="companies-bio">
                                    <h1>
                                        {{ invoice_pos.setting.CompanyName }}
                                    </h1>
                                    <h6>{{ invoice_pos.setting.footer }}</h6>
                                </div>
                            </div>
                            <!-- <br />
                            <br />
                            <br />
                            <br />
                            <br />
                            <br /> -->
                        </template>
                        <span class="clear_fixed"></span>
                        <div class="main-container-content">
                            <main class="main">
                                <div class="client-bio">
                                    <div class="info">
                                        <!-- <h6>نمبر بیل : {{ invoice_pos.sale.Ref }}</h6> -->
                                        <P>{{ invoice_pos.sale.date }}</P>
                                        <div
                                            id="bar"
                                            v-show="pos_settings.show_barcode"
                                        >
                                            <barcode
                                                class="barcode"
                                                :format="barcodeFormat"
                                                :value="invoice_pos.sale.Ref"
                                                textmargin="0"
                                                fontoptions="bold"
                                                fontSize="15"
                                                height="25"
                                                width="1"
                                            >
                                            </barcode>
                                        </div>
                                    </div>

                                    <div class="info-client">
                                        <h1>معلومات مشتری</h1>
                                        <p>
                                            <span>{{
                                                invoice_pos.sale.client_name
                                            }}</span>
                                            <img
                                                :src="'/icons/contact.png'"
                                                alt=""
                                            />
                                        </p>
                                        <p>
                                            <span>{{
                                                invoice_pos.sale.client_phone
                                            }}</span>
                                            <img
                                                :src="'/icons/phone.png'"
                                                alt=""
                                            />
                                        </p>
                                        <p>
                                            <span>{{
                                                invoice_pos.sale.client_address
                                            }}</span
                                            ><img
                                                :src="'/icons/location.png'"
                                                alt=""
                                            />
                                        </p>
                                    </div>
                                </div>
                                <table class="genral-bill-table">
                                    <thead>
                                        <tr>
                                            <th>قیمت مجموع</th>
                                            <th>قیمت</th>
                                            <th>واحد</th>
                                            <th>تعداد</th>
                                            <th>نام محصول</th>
                                            <th>شماره</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- <tr></tr>
                                        <tr></tr>
                                        <tr></tr> -->
                                        <tr
                                            v-for="(
                                                detail_invoice, index
                                            ) in invoice_pos.details"
                                            :key="index"
                                        >
                                            <td style="text-align: right">
                                                {{ detail_invoice.total }}
                                                {{
                                                    getCurrencyCode(detail_invoice.currentIndex)
                                                }}
                                            </td>
                                            <td style="text-align: right">
                                                {{ detail_invoice.total / detail_invoice.quantity }}
                                                {{
                                                    getCurrencyCode(detail_invoice.currentIndex)
                                                }}
                                            </td>
                                            <td>{{ detail_invoice.unit_sale }}</td>
                                            <td style="text-align: right">
                                                {{ detail_invoice.quantity }}

                                            </td>
                                            <!-- {{detail_invoice.unit_sale }} -->
                                            <td style="text-align: right">
                                                {{ detail_invoice.name }}
                                                <br
                                                    v-show="
                                                        detail_invoice.is_imei &&
                                                        detail_invoice.imei_number !==
                                                            null
                                                    "
                                                />
                                                <span
                                                    v-show="
                                                        detail_invoice.is_imei &&
                                                        detail_invoice.imei_number !==
                                                            null
                                                    "
                                                    >{{ $t("IMEI_SN") }} :
                                                    {{
                                                        detail_invoice.imei_number
                                                    }}</span
                                                >
                                            </td>
                                            <td style="text-align: right">
                                                {{ index + 1 }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </main>

                            <!-- <div class="total-calculated-container left-report-container"> -->
                            <!-- <tr>
                                <div class="table-report-container">
                                    <div class="total-calculted-content">
                                        <p>جمله باقی</p>
                                        <p>
                                            {{
                                                parseFloat(totalPreviousDue) +
                                                parseFloat(this.currentDue)
                                            }}
                                        </p>
                                    </div>
                                    <div class="total-calculted-content">
                                        <p>باقی قبلی</p>
                                        <p>
                                            {{
                                                formatNumber(
                                                    totalPreviousDue,
                                                    2
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <div class="total-calculted-content">
                                        <p>باقی فعلی</p>

                                        <p>
                                            {{
                                                parseFloat(
                                                    invoice_pos.sale
                                                        .GrandTotal -
                                                        invoice_pos.sale
                                                            .paid_amount
                                                ).toFixed(2)
                                            }}
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                        </p>
                                    </div>
                                    <div class="total-calculted-content">
                                        <p>رسید</p>
                                        <p>
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale
                                                        .paid_amount,
                                                    2
                                                )
                                            }}

                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                        </p>
                                    </div>
                                    <div class="total-calculted-content">
                                        <p>جمله</p>
                                        <p>
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.GrandTotal,
                                                    2
                                                )
                                            }}

{{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </tr> -->
                            <table style="border-collapse: collapse; width:40%;">
                                <!-- <tr>
                                    <th>مورد</th>
                                    <th>مقدار</th>
                                </tr> -->
                                <tbody>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                parseFloat(invoice_pos.sale.GrandTotal) -
                                                    parseFloat(invoice_pos.sale.shipping) +
                                                    parseFloat(invoice_pos.sale.discount)
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">مجموع خالص اجناس</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.shipping,
                                                    2
                                                )
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">کرایه راه</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.discount,
                                                    2
                                                )
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">تخفیف</td>
                                    </tr>

                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.GrandTotal,
                                                    2
                                                )
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">جمله</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.paid_amount,
                                                    2
                                                )
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">رسید</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{
                                                parseFloat(
                                                    invoice_pos.sale.GrandTotal -
                                                        invoice_pos.sale.paid_amount
                                                )
                                            }}
                                            {{ currencies[totalCurrencyId]?.code }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">باقی فعلی</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{ formatNumber(totalPreviousDue, 2) }}
                                        </td>
                                        <td style="text-align: right">باقی قبلی</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 5px;">
                                            {{ formatNumber(totalClientDue, 2) }}
                                        </td>
                                        <td style="text-align: right;padding: 5px;">جمله باقیات</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <span class="clear_fixed" id="bottom-item"></span>

                        <footer class="footer footer-container">
                            <template v-if="footerImageURL">
                                <div class="custom-header">
                                    <img
                                        :src="footerImageURL"
                                        class="header-image"
                                    />
                                </div>
                            </template>
                            <template v-else>
                                <div class="footer-content">
                                    <div class="notice">
                                        <p>
                                            نوت: جنس فروخته شده واپس گرفته
                                            نمیشود. بل هذا بیدون مهر و امضا مدار
                                            اعتبار نیست
                                        </p>
                                    </div>
                                    <div class="contact">
                                        <p>
                                            <span
                                                v-show="
                                                    pos_settings.show_address
                                                "
                                                >{{
                                                    invoice_pos.setting
                                                        .CompanyAdress
                                                }}</span
                                            >
                                            <img
                                                :src="'/icons/location.png'"
                                                alt="this picture may be contact image"
                                            />
                                        </p>
                                        <p>
                                            <span
                                                v-show="pos_settings.show_phone"
                                                >{{
                                                    invoice_pos.setting
                                                        .CompanyPhone
                                                }}</span
                                            >
                                            <img
                                                :src="'/icons/phone.png'"
                                                alt="this picture may be phone image"
                                            />
                                        </p>
                                        <p>
                                            <span
                                                v-show="pos_settings.show_email"
                                                >{{
                                                    invoice_pos.setting.email
                                                }}</span
                                            ><img
                                                :src="'/icons/whatsapp.png'"
                                                alt="this picture may be location image"
                                            />
                                        </p>
                                    </div>
                                </div>
                            </template>
                        </footer>
                    </div>
                    <button
                        @click="print_pos()"
                        class="btn btn-outline-primary"
                    >
                        <i class="i-Billing"></i>
                        {{ $t("print") }}
                    </button>
                </b-modal>

                <!-- bill end here -->

                <!-- Modal Show Invoice POS-->
                <b-modal
                    v-if="bill_type == 0"
                    hide-footer
                    size="sm"
                    scrollable
                    id="Show_invoice"
                    :title="$t('Invoice_POS')"
                >
                    <div id="invoice-POS">
                        <div style="margin: 0px auto">
                            <div class="info">
                                <h2 class="text-center">
                                    {{ invoice_pos.setting.CompanyName }}
                                </h2>
                                <p>
                                    <span dir="auto"
                                        >{{ $t("date") }} :
                                        {{ invoice_pos.sale.date }} <br
                                    /></span>
                                    <span
                                        dir="auto"
                                        v-show="pos_settings.show_address"
                                        >{{ $t("Adress") }} :
                                        {{ invoice_pos.setting.CompanyAdress }}
                                        <br
                                    /></span>
                                    <span
                                        dir="auto"
                                        v-show="pos_settings.show_email"
                                        >{{ $t("Email") }} :
                                        {{ invoice_pos.setting.email }} <br
                                    /></span>
                                    <span
                                        dir="auto"
                                        v-show="pos_settings.show_phone"
                                        >{{ $t("Phone") }} :
                                        {{ invoice_pos.setting.CompanyPhone }}
                                        <br
                                    /></span>
                                    <span
                                        dir="auto"
                                        v-show="pos_settings.show_customer"
                                        >{{ $t("Customer") }} :
                                        {{ invoice_pos.sale.client_name }} <br
                                    /></span>
                                </p>
                            </div>

                            <table class="table_data">
                                <tbody>
                                    <tr
                                        dir="auto"
                                        v-for="detail_invoice in invoice_pos.details"
                                    >
                                        <td dir="auto" colspan="3">
                                            {{ detail_invoice.name }}
                                            <br
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                            />
                                            <span
                                                dir="auto"
                                                v-show="
                                                    detail_invoice.is_imei &&
                                                    detail_invoice.imei_number !==
                                                        null
                                                "
                                                >{{ $t("IMEI_SN") }} :
                                                {{
                                                    detail_invoice.imei_number
                                                }}</span
                                            >
                                            <br />
                                            <span dir="auto"
                                                >{{
                                                    formatNumber(
                                                        detail_invoice.quantity,
                                                        2
                                                    )
                                                }}
                                                {{ detail_invoice.unit_sale }} x
                                                {{
                                                    formatNumber(
                                                        detail_invoice.total /
                                                            detail_invoice.quantity,
                                                        2
                                                    )
                                                }}</span
                                            >
                                        </td>
                                        <td
                                            dir="auto"
                                            style="
                                                text-align: right;
                                                vertical-align: bottom;
                                            "
                                        >
                                            {{
                                                formatNumber(
                                                    detail_invoice.total,
                                                    2
                                                )
                                            }}

                                            {{
                                                getCurrencyCode(detail_invoice.currentIndex)
                                            }}
                                        </td>
                                    </tr>

                                    <!-- <tr style="margin-top:10px" v-show="pos_settings.show_discount">
                    <td colspan="3" class="total">{{ $t('OrderTax') }}</td>
                    <td style="text-align:right;" class="total">{{ invoice_pos.symbol }}
                      {{ formatNumber(invoice_pos.sale.taxe, 2) }} ({{ formatNumber(invoice_pos.sale.tax_rate, 2) }} %)</td>
                  </tr> -->

                                    <tr
                                        dir="auto"
                                        style="margin-top: 10px"
                                        v-show="pos_settings.show_discount"
                                    >
                                        <td colspan="3" class="total">
                                            {{ $t("Discount") }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            class="total"
                                        >
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.discount,
                                                    2
                                                )
                                            }}
                                        </td>
                                    </tr>

                                    <tr
                                        dir="auto"
                                        style="margin-top: 10px"
                                        v-show="pos_settings.show_discount"
                                    >
                                        <td colspan="3" class="total">
                                            {{ $t("Shipping") }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            class="total"
                                        >
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.shipping,
                                                    2
                                                )
                                            }}
                                        </td>
                                    </tr>

                                    <tr dir="auto" style="margin-top: 10px">
                                        <td colspan="3" class="total">
                                            {{ $t("Total") }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            class="total"
                                        >
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale.GrandTotal,
                                                    2
                                                )
                                            }}
                                        </td>
                                    </tr>

                                    <tr
                                        dir="auto"
                                        v-show="
                                            invoice_pos.sale.paid_amount <
                                            invoice_pos.sale.GrandTotal
                                        "
                                    >
                                        <td colspan="3" class="total">
                                            {{ $t("Paid") }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            class="total"
                                        >
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                            {{
                                                formatNumber(
                                                    invoice_pos.sale
                                                        .paid_amount,
                                                    2
                                                )
                                            }}
                                        </td>
                                    </tr>

                                    <tr
                                        dir="auto"
                                        v-show="
                                            invoice_pos.sale.paid_amount <
                                            invoice_pos.sale.GrandTotal
                                        "
                                    >
                                        <td colspan="3" class="total">
                                            {{ $t("Due") }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            class="total"
                                        >
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                            {{
                                                parseFloat(
                                                    invoice_pos.sale
                                                        .GrandTotal -
                                                        invoice_pos.sale
                                                            .paid_amount
                                                ).toFixed(2)
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <table
                                class="change mt-3"
                                style="font-size: 10px"
                                v-show="invoice_pos.sale.paid_amount > 0"
                            >
                                <thead>
                                    <tr style="background: #eee">
                                        <th
                                            style="text-align: left"
                                            colspan="1"
                                        >
                                            {{ $t("PayeBy") }}:
                                        </th>
                                        <th
                                            style="text-align: center"
                                            colspan="2"
                                        >
                                            {{ $t("Amount") }}:
                                        </th>
                                        <th
                                            style="text-align: right"
                                            colspan="1"
                                        >
                                            {{ $t("Change") }}:
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="payment_pos in payments">
                                        <td
                                            style="text-align: left"
                                            colspan="1"
                                        >
                                            {{ payment_pos.Reglement }}
                                        </td>
                                        <td
                                            style="text-align: center"
                                            colspan="2"
                                        >
                                            {{
                                                formatNumber(
                                                    payment_pos.montant,
                                                    2
                                                )
                                            }}
                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                        </td>
                                        <td
                                            style="text-align: right"
                                            colspan="1"
                                        >
                                            {{
                                                formatNumber(
                                                    payment_pos.change,
                                                    2
                                                )
                                            }}

                                            {{
                                                currencies[totalCurrencyId]
                                                    ?.code
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div id="legalcopy" class="ml-2">
                                <p
                                    class="legal"
                                    v-show="pos_settings.show_note"
                                >
                                    <strong>{{
                                        pos_settings.note_customer
                                    }}</strong>
                                </p>
                                <div
                                    id="bar"
                                    v-show="pos_settings.show_barcode"
                                >
                                    <barcode
                                        class="barcode"
                                        :format="barcodeFormat"
                                        :value="invoice_pos.sale.Ref"
                                        textmargin="0"
                                        fontoptions="bold"
                                        fontSize="15"
                                        height="25"
                                        width="1"
                                    ></barcode>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button
                        @click="print_pos()"
                        class="btn btn-outline-primary"
                    >
                        <i class="i-Billing"></i>
                        {{ $t("print") }}
                    </button>
                </b-modal>

                <!-- Modal Add Payment-->
                <validation-observer ref="Add_payment">
                    <b-modal
                        hide-footer
                        size="lg"
                        id="Add_Payment"
                        :title="$t('AddPayment')"
                    >
                        <b-form @submit.prevent="Submit_Payment">
                            <b-row>
                                <b-col md="6">
                                    <b-row>
                                        <!-- Received  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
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
                                                    <b-form-input
                                                        @keyup="
                                                            Verified_Received_Amount(
                                                                payment.received_amount
                                                            )
                                                        "
                                                        label="Received_Amount"
                                                        :placeholder="
                                                            $t(
                                                                'Received_Amount'
                                                            )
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
                                                    <b-form-invalid-feedback
                                                        id="Received_Amount-feedback"
                                                        >{{
                                                            validationContext
                                                                .errors[0]
                                                        }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- Paying  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider
                                                name="Paying Amount"
                                                :rules="{
                                                    required: true,
                                                    regex: /^\d*\.?\d*$/,
                                                }"
                                                v-slot="validationContext"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('Paying_Amount') +
                                                        ' ' +
                                                        '*'
                                                    "
                                                >
                                                    <b-form-input
                                                        label="Paying_Amount"
                                                        @keyup="
                                                            Verified_paidAmount(
                                                                payment.amount
                                                            )
                                                        "
                                                        :placeholder="
                                                            $t('Paying_Amount')
                                                        "
                                                        v-model.number="
                                                            payment.amount
                                                        "
                                                        :state="
                                                            getValidationState(
                                                                validationContext
                                                            )
                                                        "
                                                        aria-describedby="Paying_Amount-feedback"
                                                    ></b-form-input>
                                                    <b-form-invalid-feedback
                                                        id="Paying_Amount-feedback"
                                                        >{{
                                                            validationContext
                                                                .errors[0]
                                                        }}</b-form-invalid-feedback
                                                    >
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col>

                                        <!-- change  Amount  -->
                                        <b-col lg="12" md="12" sm="12">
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

                                        <!-- Payment choice -->
                                        <!-- <b-col lg="12" md="12" sm="12">
                                            <validation-provider
                                                name="Payment choice"
                                                :rules="{ required: true }"
                                             v-slot="{
                                                        valid,
                                                        errors,
                                                    }">
                                                <b-form-group
                                                    :label="
                                                        $t('Paymentchoice') +
                                                        ' ' +
                                                        '*'
                                                    "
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
                                                        v-model="
                                                            payment.Reglement
                                                        "
                                                        @input="
                                                            Selected_PaymentMethod
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
                                                        :placeholder="
                                                            $t('PleaseSelect')
                                                        "
                                                        :options="[
                                                            {
                                                                label: 'Cash',
                                                                value: 'Cash',
                                                            },
                                                            {
                                                                label: 'credit card',
                                                                value: 'credit card',
                                                            },
                                                            {
                                                                label: 'TPE',
                                                                value: 'tpe',
                                                            },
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
                                                            {
                                                                label: 'other',
                                                                value: 'other',
                                                            },
                                                        ]"
                                                    ></v-select>
                                                    <b-form-invalid-feedback>{{
                                                        errors[0]
                                                    }}</b-form-invalid-feedback>
                                                </b-form-group>
                                            </validation-provider>
                                        </b-col> -->

                                        <!-- Payment choice -->
                                        <b-col lg="12" md="12" sm="12">
                                            <validation-provider
                                                name="Payment choice"
                                                :rules="{ required: payment.amount>0 ? true :false }"
                                                v-slot="{
                                                    valid,
                                                    errors,
                                                }"
                                            >
                                                <b-form-group
                                                    :label="
                                                        $t('Paymentchoice') +
                                                        ' ( ' +
                                                        (moneyAccount?.amount ??
                                                            0) +
                                                        ' )'
                                                    "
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
                                                        v-model="
                                                            moneyAccount.account_id
                                                        "
                                                        :options="
                                                            moneyAccounts.map(
                                                                (account) => ({
                                                                    label: account.name,
                                                                    value: account.id,
                                                                })
                                                            )
                                                        "
                                                        @input="
                                                            Selected_PaymentMethod
                                                        "
                                                        :reduce="
                                                            (label) =>
                                                                label.value
                                                        "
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

                                        <b-col
                                            md="12"
                                            v-if="
                                                payment.Reglement ==
                                                'credit card'
                                            "
                                        >
                                            <form id="payment-form">
                                                <label
                                                    for="card-element"
                                                    class="leading-7 text-sm text-gray-600"
                                                    >{{
                                                        $t("Credit_Card_Info")
                                                    }}</label
                                                >
                                                <div id="card-element">
                                                    <!-- Elements will create input elements here -->
                                                </div>
                                                <!-- We'll put the error messages in this element -->
                                                <div
                                                    id="card-errors"
                                                    class="is-invalid"
                                                    role="alert"
                                                ></div>
                                            </form>
                                        </b-col>

                                        <b-col v-if="payment.received_amount>payment.amount" lg="12" md="12" sm="12">
                                            <b-form-group :label="$t('Exchange_amount')">
                                <b-input-group  :append="exchangeMoneyAccount?.code || ''">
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

                                        <b-col v-if="payment.received_amount>payment.amount" lg="12" md="12" sm="12">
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
                                        v-model="exchageMoneyAccountId"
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


                                        </b-col>




                                        <!-- payment Note -->
                                        <b-col
                                            lg="12"
                                            md="12"
                                            sm="12"
                                            class="mt-2"
                                        >
                                            <b-form-group
                                                :label="$t('Payment_note')"
                                            >
                                                <b-form-textarea
                                                    id="textarea"
                                                    v-model="payment.notes"
                                                    rows="3"
                                                    max-rows="6"
                                                ></b-form-textarea>
                                            </b-form-group>
                                        </b-col>

                                        <!-- sale Note -->
                                        <b-col
                                            lg="12"
                                            md="12"
                                            sm="12"
                                            class="mt-2"
                                        >
                                            <b-form-group
                                                :label="$t('sale_note')"
                                            >
                                                <b-form-textarea
                                                    id="textarea"
                                                    v-model="sale.notes"
                                                    rows="3"
                                                    max-rows="6"
                                                ></b-form-textarea>
                                            </b-form-group>
                                        </b-col>
                                    </b-row>
                                </b-col>

                                <b-col md="6">
                                    <b-card>
                                        <b-list-group>
                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center"
                                            >
                                                {{ $t("TotalProducts") }}
                                                <b-badge
                                                    variant="primary"
                                                    pill
                                                    >{{
                                                        details.length
                                                    }}</b-badge
                                                >
                                            </b-list-group-item>

                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center"
                                            >
                                                {{ $t("OrderTax") }}
                                                <span class="font-weight-bold"
                                                    >{{
                                                        getCurrencyCode(totalCurrencyId)
                                                    }}
                                                    {{ sale.TaxNet.toFixed(2) }}
                                                    ({{
                                                        sale.tax_rate
                                                    }}
                                                    %)</span
                                                >
                                            </b-list-group-item>
                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center"
                                            >
                                                {{ $t("Discount") }}
                                                <span class="font-weight-bold">
                                                    <!-- {{ currentUser.currency }} -->
                                                    {{
                                                        getCurrencyCode(totalCurrencyId)
                                                    }}

                                                    {{
                                                        sale.discount.toFixed(2)
                                                    }}</span
                                                >
                                            </b-list-group-item>

                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center"
                                            >
                                                {{ $t("Shipping") }}
                                                <span class="font-weight-bold">
                                                    <!-- {{ currentUser.currency }} -->
                                                    {{
                                                        getCurrencyCode(totalCurrencyId)
                                                    }}

                                                    {{
                                                        sale.shipping.toFixed(2)
                                                    }}</span
                                                >
                                            </b-list-group-item>

                                            <b-list-group-item
                                                class="d-flex justify-content-between align-items-center"
                                            >
                                                {{ $t("Total_Payable") }}
                                                <span class="font-weight-bold">
                                                    <!-- {{ currentUser.currency }} -->
                                                    {{
                                                        getCurrencyCode(totalCurrencyId)
                                                    }}
                                                    {{
                                                        GrandTotal.toFixed(2)
                                                    }}</span
                                                >
                                            </b-list-group-item>
                                        </b-list-group>
                                    </b-card>
                                </b-col>

                                <b-col
                                    md="12"
                                    class="mt-3"
                                    style="display: flex; gap: 10px"
                                >
                                    <div>
                                        <b-button
                                            variant="primary"
                                            type="submit"
                                            :disabled="paymentProcessing"
                                            >{{
                                                $t("SaveAndPrintBill")
                                            }}</b-button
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
                                    </div>
                                    <div>
                                        <b-button
                                            variant="primary"
                                            type="button"
                                            @click="printBillFun"
                                            :disabled="paymentProcessing"
                                            >{{ $t("Save") }}</b-button
                                        >
                                        <!-- v-if="paymentProcessing" -->
                                        <!-- <div
                                            v-once
                                            class="typo__p"
                                        >
                                            <div
                                                class="spinner sm spinner-primary mt-3"
                                            ></div>
                                        </div> -->
                                    </div>
                                </b-col>
                            </b-row>
                        </b-form>
                    </b-modal>
                </validation-observer>

                <validation-observer ref="Create_Customer">
                    <b-modal
                        hide-footer
                        size="lg"
                        id="New_Customer"
                        :title="$t('Add')"
                        @shown="resetCreateCustomerValidation"
                        @hidden="resetCreateCustomerValidation"
                    >
                        <b-form
                            @submit.prevent="Submit_Customer"
                            autocomplete="off"
                        >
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
                                            :label="
                                                $t('CustomerName') + ' ' + '*'
                                            "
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
                                                :placeholder="
                                                    $t('CustomerName')
                                                "
                                                autocomplete="off"
                                                @input="
                                                    validationContext.validate
                                                "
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
                                            autocomplete="off"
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
                                            autocomplete="off"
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
                                            autocomplete="off"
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
                                            autocomplete="off"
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
                                            autocomplete="off"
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
                                            autocomplete="off"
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
            </b-row>
        </div>
    </div>
</template>

<script>
import NProgress from "nprogress";
import { mapActions, mapGetters } from "vuex";
import vueEasyPrint from "vue-easy-print";
import VueBarcode from "vue-barcode";
import FlagIcon from "vue-flag-icon";
import Util from "./../../../utils";
import { loadStripe } from "@stripe/stripe-js";
export default {
    components: {
        vueEasyPrint,
        barcode: VueBarcode,
        FlagIcon,
    },
    metaInfo: {
        title: "POS",
    },
    data() {
        return {
            bill_type: 0,
            headerImageURL: null,
            footerImageURL: null,
            currentDue: 0,
            totalPreviousDue: 0,
            totalClientDue: 0,
            currencies: [],
            selectedCurrency: { label: "", value: "" },
            langs: ["en", "fa", "pa"],
            stripe: {},
            stripe_key: "",
            moneyAccounts: [],
            cardElement: {},
            paymentProcessing: false,
            payment: {
                amount: "",
                received_amount: "",
                Reglement: "",
                notes: "",
            },
            focused: false,
            timer: null,
            search_input: "",
            product_filter: [],
            isLoading: true,
            GrandTotal: 0,
            total: 0,
            Ref: "",
            moneyAccount: {
                account_id: "",
                amount: 0,
            },
            clients: [],
            units: [],
            warehouses: [],
            payments: [],
            products: [],
            products_pos: [],
            details: [],
            detailModalKey: 0,
            updateDetailSubmitted: false,
            detail: {
                detail_id: "",
                sale_unit_id: "",
                name: "",
                Unit_price: "",
                fix_price: "",
                fix_stock: "",
                current: "",
                tax_method: "",
                discount_Method: "",
                discount: "",
                quantity: "",
                tax_percent: "",
                is_imei: false,
                imei_number: "",
                product_id: "",
            },
            categories: [],
            brands: [],
            pos_settings: {},
            product_currentPage: 1,
            paginated_Products: "",
            product_perPage: 8,
            product_totalRows: "",
            fromCurrencyAmmount: 0,
            paginated_Brands: "",
            brand_currentPage: 1,
            brand_perPage: 3,
            currentLang: "",
            saleAmountsTotal: "",
            paginated_Category: "",
            printBill: true,
            category_currentPage: 1,
            category_perPage: 3,
            barcodeFormat: "CODE128",
            invoice_pos: {
                sale: {
                    Ref: "",
                    client_name: "",
                    discount: "",
                    taxe: "",
                    date: "",
                    tax_rate: "",
                    shipping: "",
                    GrandTotal: "",
                    paid_amount: "",
                },

                details: [],
                setting: {
                    logo: "",
                    CompanyName: "",
                    CompanyAdress: "",
                    email: "",
                    CompanyPhone: "",
                },
            },
            sale: {
                warehouse_id: "",
                client_id: "",
                tax_rate: 0,
                shipping: 0,
                discount: 0,
                customeBillNumber: "",
                TaxNet: 0,
                notes: "",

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
            category_id: "",
            brand_id: "",
            totalCurrencyId: 0,
            exchangeMoneyAccounts: [],
            exchangeMoneyAccount: {},
            exchageMoneyAccountId: "",
            generalCurrencyId: 1,
            product: {
                id: "",
                code: "",
                current: "",
                quantity: "",
                check_qty: "",
                discount: "",
                DiscountNet: "",
                discount_Method: "",
                sale_unit_id: "",
                fix_stock: "",
                fix_price: "",
                name: "",
                currentIndex: "",
                unitSale: "",
                Net_price: "",
                Unit_price: "",
                Total_price: "",
                subtotal: "",
                product_id: "",
                detail_id: "",
                taxe: "",
                tax_percent: "",
                tax_method: "",
                currentUnits: [],
                product_variant_id: "",
                is_imei: "",
                imei_number: "",
                average_cost: 0,
                average_price: 0,
            },
            sound: "/audio/Beep.wav",
            audio: new Audio("/audio/Beep.wav"),
        };
    },
    computed: {
        ...mapGetters(["currentUser", "currentUserPermissions"]),
        brand_totalRows() {
            return this.brands.length;
        },
        category_totalRows() {
            return this.categories.length;
        },
    },
    mounted() {
        this.changeSidebarProperties();
        this.paginate_products(this.product_perPage, 0);
    },
    methods: {
        ...mapActions(["changeSidebarProperties", "changeThemeMode", "logout"]),
        ...mapGetters(["currentUser"]),
        logoutUser() {
            this.$store.dispatch("logout");
        },

        resetUpdateDetailValidation() {
            this.updateDetailSubmitted = false;
            if (
                this.$refs.Update_Detail &&
                typeof this.$refs.Update_Detail.reset === "function"
            ) {
                this.$refs.Update_Detail.reset();
            }
        },

        resetCreateCustomerValidation() {
            if (
                this.$refs.Create_Customer &&
                typeof this.$refs.Create_Customer.reset === "function"
            ) {
                this.$refs.Create_Customer.reset();
            }
        },

        getUpdateDetailValidationState({ valid = null } = {}) {
            if (!this.updateDetailSubmitted) {
                return null;
            }

            return valid;
        },

        showUpdateDetailError({ errors = [] } = {}) {
            return this.updateDetailSubmitted && errors.length > 0;
        },

        showUpdateDetailSelectError(errors = []) {
            return this.updateDetailSubmitted && errors.length > 0;
        },

        getUpdateDetailSelectState({ valid = null, errors = [] }) {
            if (!this.updateDetailSubmitted) {
                return null;
            }

            return errors.length > 0 ? false : valid ? true : null;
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

        normalizeWarehouses(payload) {
            const source =
                (payload && (payload.warehouses || payload.Warehouses)) || [];
            const list = Array.isArray(source)
                ? source
                : Object.values(source || {});

            return list.filter(
                (warehouse) =>
                    warehouse &&
                    warehouse.id !== undefined &&
                    warehouse.id !== null &&
                    warehouse.name !== undefined &&
                    warehouse.name !== null
            );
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

        normalizePosFormValues() {
            this.sale.client_id = this.normalizeSelectValue(this.sale.client_id);
            this.sale.warehouse_id = this.normalizeSelectValue(
                this.sale.warehouse_id
            );

            this.details = this.details.map((detail) => ({
                ...detail,
                sale_unit_id: this.normalizeSelectValue(detail.sale_unit_id),
            }));
        },

        normalizePosPaymentValues() {
            this.payment.amount = this.isEmptyValue(this.payment.amount)
                ? ""
                : String(this.payment.amount).trim();
            this.payment.received_amount = this.isEmptyValue(
                this.payment.received_amount
            )
                ? ""
                : String(this.payment.received_amount).trim();
            this.moneyAccount.account_id = this.normalizeSelectValue(
                this.moneyAccount.account_id
            );
        },

        printBillFun() {
            this.printBill = false;
            this.Submit_Payment();
        },

        SelectPaymentExchange(index){
            this.exchangeMoneyAccount =
                this.exchangeMoneyAccounts[
                    this.exchangeMoneyAccounts.findIndex((i) => i.id === index)
                ];

                console.log(this.exchangeMoneyAccount, this.payment.received_amount - this.payment.amount)
                this.fromCurrencyAmmount = this.exchangeMoneyAccount.rate *  (this.payment.received_amount - this.payment.amount)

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

            this.CaclulTotal();

            // console.log(this.payment.status)
            // this.Selected_PaymentStatus()
        },

        Selected_PaymentMethod(index) {
            const selectedIndex = this.normalizeSelectValue(index);
            const newMoneyAccount = this.moneyAccounts.find(
                (i) => String(i.id) === String(selectedIndex)
            );

            if (!newMoneyAccount) {
                this.moneyAccount.account_id = "";
                this.moneyAccount.amount = 0;
                this.moneyAccount.currency_id = "";
                this.moneyAccount.id = "";
                return;
            }

            this.moneyAccount.account_id = newMoneyAccount.id;
            this.moneyAccount.amount = newMoneyAccount.amount;
            this.moneyAccount.currency_id = newMoneyAccount.currency_id;
            this.moneyAccount.id = newMoneyAccount.id;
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

            const nextCurrency = this.getCurrencyByIndex(nextIndex);
            if (nextCurrency && nextCurrency.id !== undefined) {
                this.details[i].currency_id = nextCurrency.id;
            }

            this.details[i].Net_price =
                (this.details[i].Net_price /
                    this.getCurrencyRate(previousCurrencyId)) *
                this.getCurrencyRate(nextIndex);

            this.details[i].Net_price = this.details[i].Net_price;
            this.details[i].average_cost =
                (this.details[i].average_cost /
                    this.getCurrencyRate(previousCurrencyId)) *
                this.getCurrencyRate(nextIndex);
            this.details[i].average_price =
                (this.details[i].average_price /
                    this.getCurrencyRate(previousCurrencyId)) *
                this.getCurrencyRate(nextIndex);

            // this.Update_Detail();

            this.CaclulTotal();
            this.$forceUpdate();
            console.log(this.details[i].currency_id);
            // this.$nextTick(() => {
            // this.details[i].Net_price = this.details[i].Net_price

            // Additional operations or checks can go here
            // });
        },

        inputSale() {
            this.Update_Detail();
        },

        handleChangeUnit(units, detailId, selectedUnitId) {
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

        handleChange() {
            this.changeCurrentCurrency();
        },

        // ------------------------get currency start here----------------------------------------
        getCurrency() {
            axios
                .get("getCurrency")
                .then((response) => {
                    this.currencies = response.data.currencies;
                    let filteredCurrency = response.data.currencies.filter(
                        (item) => item.current_currency == true
                    )[0];

                    this.selectedCurrency.label = filteredCurrency.name;
                    this.selectedCurrency.value = filteredCurrency.id;

                    // console.log(this.selectedCurrency);
                })
                .catch((error) => {
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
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
        //---------------------- Event Select Payment Method ------------------------------\\
        // Selected_PaymentMethod(value) {
        //     if (value == "credit card") {
        //         setTimeout(() => {
        //             this.loadStripe_payment();
        //         }, 500);
        //     }
        // },
        async SetLocal(locale) {
            const selectedLanguage = await this.$store.dispatch("language/setLanguage", locale);
            this.$i18n.locale = selectedLanguage;
            Fire.$emit("ChangeLanguage");
        },
        handleFullScreen() {
            Util.toggleFullScreen();
        },
        logoutUser() {
            this.logout();
        },
        // ------------------------ Paginate Products --------------------\\
        Product_paginatePerPage() {
            this.paginate_products(this.product_perPage, 0);
        },
        paginate_products(pageSize, pageNumber) {
            let itemsToParse = this.products;
            this.paginated_Products = itemsToParse.slice(
                pageNumber * pageSize,
                (pageNumber + 1) * pageSize
            );
        },
        Product_onPageChanged(page) {
            this.paginate_products(this.product_perPage, page - 1);
            this.getProducts(page);
        },
        // ------------------------ Paginate Brands --------------------\\
        BrandpaginatePerPage() {
            this.paginate_Brands(this.brand_perPage, 0);
        },
        paginate_Brands(pageSize, pageNumber) {
            let itemsToParse = this.brands;
            this.paginated_Brands = itemsToParse.slice(
                pageNumber * pageSize,
                (pageNumber + 1) * pageSize
            );
        },
        BrandonPageChanged(page) {
            this.paginate_Brands(this.brand_perPage, page - 1);
        },
        // ------------------------ Paginate Categories --------------------\\
        Category_paginatePerPage() {
            this.paginate_Category(this.category_perPage, 0);
        },
        paginate_Category(pageSize, pageNumber) {
            let itemsToParse = this.categories;
            this.paginated_Category = itemsToParse.slice(
                pageNumber * pageSize,
                (pageNumber + 1) * pageSize
            );
        },
        Category_onPageChanged(page) {
            this.paginate_Category(this.category_perPage, page - 1);
        },
        //--- Submit Validate Create Sale
        Submit_Pos() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.normalizePosFormValues();

            if (
                this.$refs.create_pos &&
                typeof this.$refs.create_pos.reset === "function"
            ) {
                this.$refs.create_pos.reset();
            }

            if (this.isEmptyValue(this.sale.client_id)) {
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("Choose_Customer"),
                    this.$t("Failed")
                );
                return;
            }

            if (this.isEmptyValue(this.sale.warehouse_id)) {
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("Choose_Warehouse"),
                    this.$t("Failed")
                );
                return;
            }

            if (
                this.details.some((detail) =>
                    this.isEmptyValue(detail.sale_unit_id)
                )
            ) {
                NProgress.done();
                this.makeToast(
                    "warning",
                    this.$t("Choose_Unit_Sale"),
                    this.$t("Warning")
                );
                return;
            }

            if (this.verifiedForm()) {
                Fire.$emit("pay_now");
            } else {
                NProgress.done();
            }
        },
        //---Submit Validation Update Detail
        submit_Update_Detail() {
            this.resetUpdateDetailValidation();
            this.detail.tax_method = this.normalizeSelectValue(
                this.detail.tax_method
            );
            this.detail.discount_Method = this.normalizeSelectValue(
                this.detail.discount_Method
            );
            this.detail.sale_unit_id = this.normalizeSelectValue(
                this.detail.sale_unit_id
            );

            const hasMissingRequiredField = [
                this.detail.Unit_price,
                this.detail.tax_method,
                this.detail.tax_percent,
                this.detail.discount_Method,
                this.detail.discount,
                this.detail.sale_unit_id,
            ].some((value) => this.isEmptyValue(value));

            if (hasMissingRequiredField) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            const unitPrice = Number(this.detail.Unit_price);
            const taxPercent = Number(this.detail.tax_percent);
            const discount = Number(this.detail.discount);

            if (
                [unitPrice, taxPercent, discount].some(Number.isNaN) ||
                unitPrice < 0 ||
                taxPercent < 0 ||
                discount < 0
            ) {
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (this.detail.is_imei && this.isEmptyValue(this.detail.imei_number)) {
                this.makeToast(
                    "warning",
                    this.$t("Add_product_IMEI_Serial_number"),
                    this.$t("Warning")
                );
                return;
            }

            this.Update_Detail();
        },
        //------ Validate Form Submit_Payment
        Submit_Payment() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.normalizePosPaymentValues();

            if (
                this.$refs.Add_payment &&
                typeof this.$refs.Add_payment.reset === "function"
            ) {
                this.$refs.Add_payment.reset();
            }

            const paymentAmount = Number(this.payment.amount);
            const receivedAmount = Number(this.payment.received_amount);
            const grandTotal = Number(this.GrandTotal || 0);

            if (
                this.isEmptyValue(this.payment.received_amount) ||
                Number.isNaN(receivedAmount)
            ) {
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (
                this.isEmptyValue(this.payment.amount) ||
                Number.isNaN(paymentAmount)
            ) {
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (paymentAmount > 0 && this.isEmptyValue(this.moneyAccount.account_id)) {
                NProgress.done();
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (!this.isEmptyValue(this.moneyAccount.account_id)) {
                this.Selected_PaymentMethod(this.moneyAccount.account_id);
            }

            if (paymentAmount > receivedAmount) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Received_amount"),
                    this.$t("Warning")
                );
                this.payment.received_amount = 0;
                NProgress.done();
            } else if (paymentAmount > grandTotal) {
                this.makeToast(
                    "warning",
                    this.$t("Paying_amount_is_greater_than_Grand_Total"),
                    this.$t("Warning")
                );
                this.payment.amount = 0;
                NProgress.done();
            } else {
                this.CreatePOS();
            }
        },
        //------------- Submit Validation Create & Edit Customer
        Submit_Customer() {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.$refs.Create_Customer.validate().then((success) => {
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
        //---------------------- Event Select Warehouse ------------------------------\\
        // Selected_Warehouse(value) {
        //     this.search_input = "";
        //     this.product_filter = [];
        //     this.Get_Products_By_Warehouse(value);
        //     this.getProducts(1);
        // },

        Selected_Warehouse(value) {
            this.search_input = "";
            this.product_filter = [];
            this.sale.warehouse_id = value;
            this.Get_Products_By_Warehouse(value);
            this.getProducts(1);
        },

        //------------------------------------ Get Products By Warehouse -------------------------\\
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
                    //   console.log(response.data);
                    this.products_pos = response.data;
                    NProgress.done();
                })
                .catch((error) => {});
        },
        //----------------------------------------- Add Detail of Sale -------------------------\\
        add_product(code) {
            this.audio.play();
            if (this.details.some((detail) => detail.code === code)) {
                this.increment_qty_scanner(code);
                // Complete the animation of theprogress bar.
                NProgress.done();
            } else {
                if (this.details.length > 0) {
                    this.order_detail_id();
                } else if (this.details.length === 0) {
                    this.product.detail_id = 1;
                }
                this.details.push(this.product);
                if (this.product.is_imei) {
                    this.Modal_Updat_Detail(this.product);
                }
            }
        },
        //-------------------------------- order detail id -------------------------\\
        order_detail_id() {
            this.product.detail_id = 0;
            var len = this.details.length;
            this.product.detail_id = this.details[len - 1].detail_id + 1;
        },
        //---------------------- get_units ------------------------------\\
        get_units(value) {
            axios
                .get("get_units?id=" + value)
                .then(({ data }) => (this.units = data));
        },
        //------ Show Modal Update Detail Product
        Modal_Updat_Detail(detail) {
            this.detail = {
                detail_id: detail.detail_id ?? "",
                sale_unit_id: this.normalizeSelectValue(detail.sale_unit_id),
                name: detail.name ?? "",
                Unit_price: detail.Unit_price ?? "",
                fix_price: detail.fix_price ?? "",
                fix_stock: detail.fix_stock ?? "",
                current: detail.current ?? "",
                tax_method: this.normalizeSelectValue(detail.tax_method),
                discount_Method: this.normalizeSelectValue(
                    detail.discount_Method
                ),
                discount: detail.discount ?? "",
                quantity: detail.quantity ?? "",
                tax_percent: detail.tax_percent ?? "",
                is_imei: Boolean(detail.is_imei),
                imei_number: detail.imei_number ?? "",
                product_id: detail.product_id ?? "",
            };
            this.get_units(detail.product_id);
            this.detailModalKey += 1;
            this.resetUpdateDetailValidation();
            this.$nextTick(() => {
                this.$bvModal.show("form_Update_Detail");
            });
        },
        //------ Submit Update Detail Product
        Update_Detail() {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id === this.detail.detail_id) {
                    // this.convert_unit();
                    for (var k = 0; k < this.units.length; k++) {
                        if (this.units[k].id == this.detail.sale_unit_id) {
                            if (this.units[k].operator == "/") {
                                this.details[i].current =
                                    this.detail.fix_stock *
                                    this.units[k].operator_value;
                                this.details[i].unitSale =
                                    this.units[k].ShortName;
                            } else {
                                this.details[i].current =
                                    this.detail.fix_stock /
                                    this.units[k].operator_value;
                                this.details[i].unitSale =
                                    this.units[k].ShortName;
                            }
                        }
                    }
                    if (this.details[i].current < this.details[i].quantity) {
                        this.details[i].quantity = this.details[i].current;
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
                        this.details[i].Net_price = parseFloat(
                            this.details[i].Unit_price -
                                this.details[i].DiscountNet
                        );
                        this.details[i].taxe = parseFloat(
                            (this.details[i].tax_percent *
                                (this.details[i].Unit_price -
                                    this.details[i].DiscountNet)) /
                                100
                        );
                        this.details[i].Total_price = parseFloat(
                            this.details[i].Net_price + this.details[i].taxe
                        );
                    } else {
                        //Inclusive
                        this.details[i].Net_price = parseFloat(
                            (this.details[i].Unit_price -
                                this.details[i].DiscountNet) /
                                (this.details[i].tax_percent / 100 + 1)
                        );
                        this.details[i].taxe = parseFloat(
                            this.details[i].Unit_price -
                                this.details[i].Net_price -
                                this.details[i].DiscountNet
                        );
                        this.details[i].Total_price = parseFloat(
                            this.details[i].Net_price + this.details[i].taxe
                        );
                    }
                    this.$forceUpdate();
                }
            }
            this.CaclulTotal();
            setTimeout(() => {
                this.$bvModal.hide("form_Update_Detail");
                this.resetUpdateDetailValidation();
            }, 1000);
        },
        //-- check Qty of  details order if Null or zero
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
        //------------------------------ Print -------------------------\\
        print_pos() {
            var divContents = document.getElementById("invoice-POS").innerHTML;
            var a = window.open("", "", "height=500, width=500");

            if (this.bill_type == 0) {
                a.document.write(
                    '<link rel="stylesheet" href="/css/pos_print.css"><html>'
                );
            } else if (this.bill_type == 1) {
                a.document.write(
                    '<link rel="stylesheet" href="/css/pos_custom_bill.css"><html>'
                );
            }
            else {

                a.document.write(
                    '<link rel="stylesheet" href="/css/pos_custom_bill_2.css"><html>'
                );

            }

            a.document.write("<body >");
            a.document.write(divContents);
            a.document.write("</body></html>");
            a.document.close();

            setTimeout(() => {
                a.print();
            }, 1000);
        },
        //-------------------------------- Invoice POS ------------------------------\\
        Invoice_POS(id) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get("sales_print_invoice/" + id)
                .then((response) => {
                    console.log(response.data);

                    this.invoice_pos = response.data;
                    this.payments = response.data.payments;
                    this.currentDue = response.data.sale.currentDue;
                    this.totalPreviousDue = response.data.total_previous_due;
                    this.totalClientDue = response.data.total_client_due;
                    this.saleAmountsTotal = response.data.saleAmountsTotal;
                    const systemBill = response.data.systemBill || {};
                    this.bill_type = systemBill.bill_type || 0;
                    this.headerImageURL = systemBill.header_image
                        ? "/images/headers/" + systemBill.header_image
                        : null;
                    this.footerImageURL = systemBill.footer_image
                        ? "/images/footers/" + systemBill.footer_image
                        : null;

                    this.pos_settings = response.data.pos_settings;
                    setTimeout(() => {
                        // Complete the animation of the  progress bar.
                        NProgress.done();
                        this.$bvModal.show("Show_invoice");
                    }, 500);

                    if (response.data.pos_settings.is_printable) {
                        setTimeout(() => this.print_pos(), 1000);
                    }
                })
                .catch(() => {
                    // Complete the animation of the  progress bar.
                    setTimeout(() => NProgress.done(), 500);
                });
        },
        //----------------------------------Process Payment ------------------------------\\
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
                    .post("pos/create_pos", {
                        client_id: this.sale.client_id,
                        warehouse_id: this.sale.warehouse_id,
                        tax_rate: this.sale.tax_rate ? this.sale.tax_rate : 0,
                        TaxNet: this.sale.TaxNet ? this.sale.TaxNet : 0,
                        discount: this.sale.discount ? this.sale.discount : 0,
                        shipping: this.sale.shipping ? this.sale.shipping : 0,
                        details: this.details,
                        GrandTotal: this.GrandTotal,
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
                        if (response.data.success === true) {
                            // Complete the animation of theprogress bar.
                            NProgress.done();
                            this.Invoice_POS(response.data.id);
                            this.$bvModal.hide("Add_Payment");
                            this.Reset_Pos();
                        }
                    })
                    .catch((error) => {
                        this.paymentProcessing = false;
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                        this.makeToast(
                            "danger",
                            this.$t("InvalidData"),
                            this.$t("Failed")
                        );
                    });
            }
        },
        //----------------------------------Create POS ------------------------------\\
        CreatePOS() {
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
                    .post("pos/create_pos", {
                        client_id: this.sale.client_id,
                        warehouse_id: this.sale.warehouse_id,
                        tax_rate: this.sale.tax_rate ? this.sale.tax_rate : 0,
                        TaxNet: this.sale.TaxNet ? this.sale.TaxNet : 0,
                        discount: this.sale.discount ? this.sale.discount : 0,
                        shipping: this.sale.shipping ? this.sale.shipping : 0,
                        customeBillNumber: this.sale.customeBillNumber,
                        notes: this.sale.notes,
                        details: this.details,
                        GrandTotal: this.GrandTotal,
                        payment: this.payment,
                        moneyAccount: this.moneyAccount,
                        generalCurrencyId: this.generalCurrencyId,
                        amount: parseFloat(this.payment.amount).toFixed(2),
                        received_amount: parseFloat(
                            this.payment.received_amount
                        ).toFixed(2),
                        exchangeMoneyAccount_id:this.exchangeMoneyAccount.id,
                        exchangeAmount:this.fromCurrencyAmmount,
                        change: parseFloat(
                            this.payment.received_amount - this.payment.amount
                        ).toFixed(2),
                    })
                    .then((response) => {
                        if (response.data.success === true) {
                            // Complete the animation of theprogress bar.
                            NProgress.done();
                            console.log(response.data);
                            this.totalPreviousDue =
                                response.data.total_previous_due;
                            this.totalClientDue =
                                response.data.total_client_due;
                            this.paymentProcessing = false;

                            if (this.printBill) {
                                this.Invoice_POS(response.data.id);
                            }
                            this.$bvModal.hide("Add_Payment");
                            this.Reset_Pos();
                        }
                    })
                    .catch((error) => {
                        // Complete the animation of theprogress bar.
                        NProgress.done();
                        this.paymentProcessing = false;
                        this.makeToast(
                            "danger",
                            this.$t("InvalidData"),
                            this.$t("Failed")
                        );
                    });
            }
        },
        //------------------------------Formetted Numbers -------------------------\\
        formatNumber(number, dec) {
            if (number === null) {
                return ""; // Handle null value as needed
            }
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
        //---------------------------------Get Product Details ------------------------\\
        Get_Product_Details(product, product_id) {
            axios.get("products/" + product_id).then((response) => {
                this.product.discount = 0;
                this.product.DiscountNet = 0;
                this.product.currentIndex = 0;
                this.product.discount_Method = "2";
                this.product.product_id = response.data.id;
                this.product.name = response.data.name;
                this.product.Net_price = response.data.Net_price;
                this.product.Total_price = response.data.Total_price;
                this.product.Unit_price = response.data.Unit_price;
                this.product.taxe = response.data.tax_price;
                this.product.tax_method = response.data.tax_method;
                this.product.tax_percent = response.data.tax_percent;
                this.product.unitSale = response.data.unitSale;
                this.product.product_variant_id = product.product_variant_id;
                this.product.code = product.code;
                this.product.fix_price = response.data.fix_price;
                this.product.sale_unit_id = response.data.sale_unit_id;
                this.product.is_imei = response.data.is_imei;
                this.product.currency_id = response.data.currency_id;
                this.product.average_cost = response.data.average_cost || 0;
                this.product.average_price = response.data.average_price || 0;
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
                this.product.currentUnits = response.data.units;
                this.product.imei_number = "";
                this.add_product(product.code);
                this.CaclulTotal();
                // Complete the animation of theprogress bar.
                NProgress.done();
            });
        },
        //----------- Calcul Total
        CaclulTotal() {
            this.total = 0;
            for (var i = 0; i < this.details.length; i++) {
                var tax = this.details[i].taxe * this.details[i].quantity;

                this.details[i].subtotal = parseFloat(
                    this.details[i].quantity * (this.details[i].Net_price + tax)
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
            // / ((this.currencies[this.details[i].currentIndex]).rate) * ((this.currencies[this.totalCurrencyId]).rate)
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
        },
        //-------Verified QTY
        Verified_Qty(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id === id) {
                    if (isNaN(detail.quantity)) {
                        this.details[i].quantity = detail.current;
                    }
                    // if (detail.quantity > detail.current) {
                    //     this.makeToast(
                    //         "warning",
                    //         this.$t("LowStock"),
                    //         this.$t("Warning")
                    //     );
                    //     this.details[i].quantity = detail.current;
                    // } else {
                        this.details[i].quantity = detail.quantity;
                    // }
                }
            }
            this.$forceUpdate();
            this.CaclulTotal();
        },
        //----------------------------------- Increment QTY with barcode scanner ------------------------------\\
        increment_qty_scanner(code) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].code === code) {
                    // if (
                    //     this.details[i].quantity + 1 >
                    //     this.details[i].current
                    // )
                    // {
                    //     this.makeToast(
                    //         "warning",
                    //         this.$t("LowStock"),
                    //         this.$t("Warning")
                    //     );
                    // } else {
                        this.details[i].quantity++;
                    // }
                }
            }
            this.CaclulTotal();
            this.$forceUpdate();
        },
        //----------------------------------- Increment QTY ------------------------------\\
        increment(id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == id) {
                    // if (
                    //     this.details[i].quantity + 1 >
                    //     this.details[i].current
                    // ) {
                    //     this.makeToast(
                    //         "warning",
                    //         this.$t("LowStock"),
                    //         this.$t("Warning")
                    //     );
                    // } else {
                        this.details[i].quantity++;
                    // }
                }
            }
            this.CaclulTotal();
            this.$forceUpdate();
        },
        //----------------------------------- decrement QTY ------------------------------\\
        decrement(detail, id) {
            for (var i = 0; i < this.details.length; i++) {
                if (this.details[i].detail_id == id) {
                    // if (
                    //     detail.quantity - 1 > detail.current ||
                    //     detail.quantity - 1 < 1
                    // ) {
                    //     this.makeToast(
                    //         "warning",
                    //         this.$t("LowStock"),
                    //         this.$t("Warning")
                    //     );
                    // } else {
                        this.details[i].quantity--;
                    }
                // }
            }
            this.CaclulTotal();
            this.$forceUpdate();
        },

        //---------- keyup OrderTax
        keyup_OrderTax() {
            if (isNaN(this.sale.tax_rate)) {
                this.sale.tax_rate = 0;
            } else if (this.sale.tax_rate == "") {
                this.sale.tax_rate = 0;
                this.CaclulTotal();
            } else {
                this.CaclulTotal();
            }
        },
        //---------- keyup Discount
        keyup_Discount() {
            if (isNaN(this.sale.discount)) {
                this.sale.discount = 0;
            } else if (this.sale.discount == "") {
                this.sale.discount = 0;
                this.CaclulTotal();
            } else {
                this.CaclulTotal();
            }
        },
        //---------- keyup Shipping
        keyup_Shipping() {
            if (isNaN(this.sale.shipping)) {
                this.sale.shipping = 0;
            } else if (this.sale.shipping == "") {
                this.sale.shipping = 0;
                this.CaclulTotal();
            } else {
                this.CaclulTotal();
            }
        },
        //---------- keyup paid Amount
        Verified_paidAmount() {
            if (isNaN(this.payment.amount)) {
                this.payment.amount = 0;
            } else {
                if (this.payment.amount > this.payment.received_amount) {
                    this.makeToast(
                        "warning",
                        this.$t(
                            "Paying_amount_is_greater_than_Received_amount"
                        ),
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
            }

            if(this.payment.received_amount == this.payment.amount){
                this.fromCurrencyAmmount=0;
                this.exchangeMoneyAccount={}
            }
        },
        //---------- keyup Received Amount
        Verified_Received_Amount() {
            if (isNaN(this.payment.received_amount)) {
                this.payment.received_amount = 0;
            }

            if(this.payment.received_amount == this.payment.amount){
                this.fromCurrencyAmmount=0;
                this.exchangeMoneyAccount={}
            }
        },
        //-----------------------------------Delete Detail Product ------------------------------\\
        delete_Product_Detail(id) {
            for (var i = 0; i < this.details.length; i++) {
                if (id === this.details[i].detail_id) {
                    this.details.splice(i, 1);
                    this.CaclulTotal();
                }
            }
        },
        //----------Reset Pos
        Reset_Pos() {
            this.details = [];
            this.product = {};
            this.payment = {
                amount: "",
                received_amount: "",
                Reglement: "",
                notes: "",
            };
            this.sale.tax_rate = 0;
            this.sale.TaxNet = 0;
            this.sale.shipping = 0;
            this.sale.discount = 0;
            this.GrandTotal = 0;
            this.total = 0;
            this.category_id = "";
            this.brand_id = "";
            this.getProducts(1);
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
            this.product.code = result.code;
            this.product.current = result.qte_sale;
            this.product.fix_stock = result.qte;
            if (result.qte_sale < 1) {
                this.product.quantity = result.qte_sale;
            } else {
                this.product.quantity = 1;
            }
            this.product.product_variant_id = result.product_variant_id;
            this.Get_Product_Details(result, result.id);
            this.search_input = "";
            this.$refs.product_autocomplete.value = "";
            this.product_filter = [];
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
                this.sale.warehouse_id != "" &&
                this.sale.warehouse_id != null
            ) {
                this.timer = setTimeout(() => {
                    const product_filter = this.products_pos.filter(
                        (product) =>
                            product.code === this.search_input ||
                            product.barcode.includes(this.search_input)
                    );
                    if (product_filter.length === 1) {
                        this.Check_Product_Exist(
                            product_filter[0],
                            product_filter[0].id
                        );
                    } else {
                        this.product_filter = this.products_pos.filter(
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

        //---------------------------------- Check if Product Exist in Order List ---------------------\\
        Check_Product_Exist(product, id) {
            // this.audio.play();
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            this.product = {};
            this.product.current = product.qte_sale;
            this.product.fix_stock = product.qte;
            if (product.qte_sale < 1) {
                this.product.quantity = product.qte_sale;
            } else {
                this.product.quantity = 1;
            }
            this.Get_Product_Details(product, id);
            NProgress.done();
            this.search_input = "";
            this.$refs.product_autocomplete.value = "";
            this.product_filter = [];
        },
        //--- Get Products by Category
        Products_by_Category(id) {
            this.category_id = id;
            this.getProducts(1);
        },
        //--- Get Products by Brand
        Products_by_Brands(id) {
            this.brand_id = id;
            this.getProducts(1);
        },
        //--- Get All Category
        getAllCategory() {
            this.category_id = "";
            this.getProducts(1);
        },
        //--- Get All Brands
        GetAllBrands() {
            this.brand_id = "";
            this.getProducts(1);
        },
        //------------------------------- Get Products with Filters ------------------------------\\
        getProducts(page = 1) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    "pos/get_products_pos?page=" +
                        page +
                        "&category_id=" +
                        this.category_id +
                        "&brand_id=" +
                        this.brand_id +
                        "&warehouse_id=" +
                        this.sale.warehouse_id +
                        "&stock=" +
                        1
                )
                .then((response) => {
                    // console.log(response.data);
                    this.products = response.data.products;
                    this.product_totalRows = response.data.totalRows;
                    this.Product_paginatePerPage();
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                })
                .catch((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                });
        },

        changeCurrentCurrency() {
            axios
                .post("changeCurrentCurrency ", {
                    currentCurrency: this.selectedCurrency,
                })
                .then((response) => {
                    this.getCurrency();
                    this.makeToast(
                        "success",
                        this.$t("Success"),
                        this.$t("Currency_changed")
                    );
                    window.location.reload();
                })
                .catch((error) => {
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },
        //---------------------------------------Get Elements ------------------------------\\
        GetElementsPos() {
            axios
                .get("pos/data_create_pos")
                .then((response) => {
                    const responseData = response.data || {};
                    console.log(responseData);
                    this.bill_type = responseData?.systemBill?.bill_type || 0;
                    // valueItem = response.data.systemBill.header_image;
                    // console.log(valueItem)

                    // this.headerImageURL = '/images/headers/' + response.data.systemBill.header_image
                    // this.footerImageURL = '/images/footers/' + response.data.systemBill.footer_image

                    // Check if header_image exists in the response
                    if (responseData.systemBill.header_image) {
                        this.headerImageURL =
                            "/images/headers/" +
                            responseData.systemBill.header_image;
                    } else {
                        // Handle the case when header_image doesn't exist
                        this.headerImageURL = null; // or any default image URL
                    }

                    // Check if footer_image exists in the response
                    if (responseData.systemBill.footer_image) {
                        this.footerImageURL =
                            "/images/footers/" +
                            responseData.systemBill.footer_image;
                    } else {
                        // Handle the case when footer_image doesn't exist
                        this.footerImageURL = null; // or any default image URL
                    }

                    this.clients = responseData.clients;
                    const moneyAccountsSource =
                        responseData.moneyAccounts || responseData.money_accounts || [];
                    const normalizedMoneyAccounts = Array.isArray(moneyAccountsSource)
                        ? moneyAccountsSource
                        : Object.values(moneyAccountsSource || {});
                    this.moneyAccounts = normalizedMoneyAccounts;
                    this.exchangeMoneyAccounts = normalizedMoneyAccounts;
                    const hasCurrentMoneyAccount = this.moneyAccounts.some(
                        (account) =>
                            String(account.id) ===
                            String(this.moneyAccount.account_id)
                    );
                    if (!hasCurrentMoneyAccount) {
                        if (this.moneyAccounts.length > 0) {
                            this.Selected_PaymentMethod(this.moneyAccounts[0].id);
                        } else {
                            this.moneyAccount.account_id = "";
                            this.moneyAccount.amount = 0;
                        }
                    }
                    this.warehouses = this.normalizeWarehouses(responseData);
                    this.categories = responseData.categories;
                    const currentLang = this.$i18n.locale;
                    console.log(currentLang);
                    this.currentLang = currentLang;

                    this.generalCurrencyId = responseData.currency_id;

                    this.currencies.forEach((currency, i) => {
                        if (currency.id === this.generalCurrencyId) {
                            this.totalCurrencyId = i; // Assign the index if currency is found
                        }
                    });
                    // totalCurrencyId
                    this.brands = responseData.brands;
                    // this.pos_settings = response.data.pos_settings;
                    this.sale.warehouse_id = this.normalizeSelectValue(
                        responseData.defaultWarehouse
                    );
                    this.sale.client_id = this.normalizeSelectValue(
                        responseData.defaultClient
                    );

                    this.getProducts();

                    if (
                        !this.isEmptyValue(this.sale.warehouse_id)
                    ) {
                        this.Get_Products_By_Warehouse(
                            this.sale.warehouse_id
                        );
                    }
                    this.paginate_Brands(this.brand_perPage, 0);
                    this.paginate_Category(this.category_perPage, 0);
                    this.stripe_key = responseData.stripe_key;
                    this.isLoading = false;
                })
                .catch((response) => {
                    this.isLoading = false;
                });
        },
    },
    //-------------------- Created Function -----\\
    created() {
        this.getCurrency();
        this.GetElementsPos();
        Fire.$on("pay_now", () => {
            setTimeout(() => {
                this.payment.amount = this.formatNumber(this.GrandTotal, 2);
                this.payment.received_amount = this.formatNumber(
                    this.GrandTotal,
                    2
                );
                this.payment.Reglement = "Cash";

                const hasCurrentMoneyAccount = this.moneyAccounts.some(
                    (account) =>
                        String(account.id) === String(this.moneyAccount.account_id)
                );
                if (
                    (!hasCurrentMoneyAccount ||
                        this.isEmptyValue(this.moneyAccount.account_id)) &&
                    this.moneyAccounts.length > 0
                ) {
                    this.Selected_PaymentMethod(this.moneyAccounts[0].id);
                }

                if (
                    this.$refs.Add_payment &&
                    typeof this.$refs.Add_payment.reset === "function"
                ) {
                    this.$refs.Add_payment.reset();
                }

                this.$bvModal.show("Add_Payment");
                // Complete the animation of theprogress bar.
                NProgress.done();
            }, 500);
        });
    },
};
</script>

<style>
.total {
    font-weight: bold;
    font-size: 14px;
    /* text-transform: uppercase; */
    /* height: 50px; */
}

.contact img {
    width: 0.625em;
}

.pos-currency-btn.input-group-text {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.05rem 0.45rem !important;
    font-size: 0.72rem !important;
    line-height: 1.1 !important;
    min-height: 1.25rem !important;
    height: auto !important;
}

.pos-lang-grid {
    width: auto;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 0.25rem 0.5rem;
}

.pos-lang-grid > a {
    width: auto;
    padding: 0.35rem 0.5rem;
    display: flex;
    align-items: center;
    justify-content: flex-start;
}

.pos-lang-grid > a:hover {
    background: rgba(255, 255, 255, 0.12) !important;
    color: inherit;
}

.pos-qty-btn.btn.btn-sm {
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

.pos-avg-label {
    display: flex;
    gap: 0.35rem;
    font-size: 0.75rem;
    color: #6c757d;
    line-height: 1.2;
    margin-top: 2px;
}

body .pos_page #pos .input-customer .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    min-width: 38px;
    padding: 0 0.75rem;
    line-height: 1;
}

body .pos_page #pos .input-customer .btn i {
    line-height: 1;
}

body.dark-theme .pos_page,
body.dark-theme .pos_page .app-admin-wrap,
body.dark-theme .pos_page #pos {
    background: var(--app-bg) !important;
    background-image: none !important;
}

body.dark-theme .pos_page .b-sidebar,
body.dark-theme .pos_page .b-sidebar .b-sidebar-body {
    background: var(--app-bg) !important;
    color: var(--app-text) !important;
}

body.dark-theme .pos_page #pos .grandtotal {
    background: var(--app-surface) !important;
    color: var(--app-text) !important;
}

body.dark-theme .pos_page .gull-pagination .page-link {
    background: var(--app-surface) !important;
    border-color: var(--app-border) !important;
    color: var(--app-text) !important;
}

body.dark-theme .pos_page .gull-pagination .page-item.active .page-link {
    background: var(--app-primary) !important;
    border-color: var(--app-primary) !important;
    color: #ffffff !important;
}

body.dark-theme .pos_page .gull-pagination .page-link:hover,
body.dark-theme .pos_page .gull-pagination .page-link:focus {
    background: var(--app-surface-tint) !important;
    color: var(--app-text) !important;
}

body.dark-theme .pos_page .gull-pagination .page-item.disabled .page-link {
    background: var(--app-surface-muted) !important;
    border-color: var(--app-border) !important;
    color: var(--app-text-muted) !important;
}

</style>



