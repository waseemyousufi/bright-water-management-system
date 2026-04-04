<template>
    <div class="main-content loan-page">
        <breadcumb :page="$t('Loan')" :folder="$t('Reports')" />
        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>

        <b-row v-if="!isLoading">
            <b-col md="12">
                <b-card
                    no-body
                    class="card mb-30 loan-table-shell"
                    header-bg-variant="transparent "
                >
                    <b-tabs
                        class="loan-tabs"
                        active-nav-item-class="nav nav-tabs"
                        content-class="mt-3 loan-tabs-content"
                    >
                        <!-- PaymentSent Table -->
                        <b-tab :title="$t('Payment_Sent')">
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
                                    enabled: true,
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
                                <template v-slot:selected-row-actions>
                                <div>
                                    <button
                                        class="btn btn-danger btn-sm"
                                        @click="delete_by_selected()"
                                    >
                                        {{ $t("Del") }}
                                    </button>
                                </div>
                                </template>
                                <template v-slot:table-actions>
                                <div class="mt-2 mb-3">
                                    <b-button
                                        type="button"
                                        class="btn-sm btn btn-primary btn-icon m-1"
                                        @click="New_LoanPaymentSent()"
                                    >
                                        <span class="ul-btn__icon">
                                            <i class="i-Add"></i>
                                        </span>
                                        <span class="ul-btn__text ml-1">{{
                                            $t("Add")
                                        }}</span>
                                    </b-button>
                                </div>
                                </template>

                                <template v-slot:table-row="props">
                                    <span
                                        v-if="props.column.field == 'actions'"
                                    >
                                        <a
                                            @click="
                                                Edit_LoanPaymentSent(props.row)
                                            "
                                            title="Edit"
                                            v-b-tooltip.hover
                                        >
                                            <i
                                                class="i-Edit text-25 text-success"
                                            ></i>
                                        </a>
                                        <a
                                            title="Delete"
                                            v-b-tooltip.hover
                                            @click="
                                                Remove_LoanPaymentSent(
                                                    props.row.id
                                                )
                                            "
                                        >
                                            <i
                                                class="i-Close-Window text-25 text-danger"
                                            ></i>
                                        </a>
                                    </span>
                                </template>
                            </vue-good-table>

                            <validation-observer ref="create_account">
                                <b-modal
                                    hide-footer
                                    size="lg"
                                    id="New_LoanPaymentSent"
                                    :title="editmode ? $t('Edit') : $t('Add')"
                                >
                                    <b-form
                                        @submit.prevent="Submit_LoanPaymentSent"
                                    >
                                        <b-row>
                                            <!--  LoanPaymentSent  name-->
                                            <!-- <b-col md="12">
                                                <validation-provider
                                                    name="account name"
                                                    :rules="{
                                                        required: true,
                                                        min: 3,
                                                    }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="
                                                            $t('AccountName') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <b-form-input
                                                            :placeholder="
                                                                $t(
                                                                    'Enter_LoanPaymentSent_name'
                                                                )
                                                            "
                                                            :state="
                                                                getValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            aria-describedby="Name-feedback"
                                                            label="Name"
                                                            v-model="
                                                                account.name
                                                            "
                                                        ></b-form-input>
                                                        <b-form-invalid-feedback
                                                            id="Name-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col> -->
                                            <!-- v-model="" -->
                                            <!-- date  -->
                                            <b-col lg="6" md="6" sm="12">
                                                <validation-provider
                                                    name="date"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="
                                                            $t('date') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <b-form-input
                                                            :state="
                                                                getValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            aria-describedby="date-feedback"
                                                            type="date"
                                                            v-model="loan.date"
                                                        ></b-form-input>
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
                                            <b-col md="6" class="mb-3">
                                                <b-form-group
                                                    :label="$t('Person_Type') + ' *'"
                                                >
                                                    <v-select
                                                        v-model="selectedPersonType"
                                                        :options="personTypeOptions"
                                                        :reduce="(option) => option.value"
                                                        :clearable="false"
                                                        :placeholder="$t('Select_Person_Type')"
                                                        @input="onPersonTypeChange"
                                                    />
                                                </b-form-group>
                                            </b-col>
                                            <!-- loanPeople -->
                                            <b-col md="6" class="mb-3">
                                                <validation-provider
                                                    name="loanPeople"
                                                    :rules="{ required: true }"
                                                 v-slot="{
                                                            valid,
                                                            errors,
                                                        }">
                                                    <b-form-group
                                                        :label="
                                                            $t('PERSON') +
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
                                                                loan.loanPeople
                                                            "
                                                            :reduce="
                                                                (label) =>
                                                                    label.value
                                                            "
                                                            :disabled="editmode"
                                                            :placeholder="
                                                                $t(
                                                                    'Choose_People'
                                                                )
                                                            "
                                                            :options="
                                                                filteredLoanPeopleOptions.map(
                                                                    (
                                                                        loanPeople
                                                                    ) => ({
                                                                        label: loanPeople.name,
                                                                        value: loanPeople.id,
                                                                    })
                                                                )
                                                            "
                                                        />
                                                        <b-form-invalid-feedback
                                                            >{{
                                                                errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- class="mr-2" -->
                                            <b-col md="6">
                                                <validation-provider
                                                    name="moneyAccount"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="
                                                            $t('MoneyAccount') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <!-- :reduce="label => label.value" -->
                                                        <v-select
                                                            :placeholder="
                                                                $t(
                                                                    'Choose_MoneyAccount'
                                                                )
                                                            "
                                                            v-model="
                                                                loan.account_id
                                                            "
                                                            :disabled="editmode"
                                                            :options="
                                                                moneyAccounts.map(
                                                                    (
                                                                        account
                                                                    ) => ({
                                                                        label: account.name,
                                                                        value: account.id,
                                                                    })
                                                                )
                                                            "
                                                            :reduce="
                                                                (account) =>
                                                                    account.value
                                                            "
                                                            :state="
                                                                getValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            @input="
                                                                handleChangeCurrency
                                                            "
                                                            aria-describedby="currency-feedback"
                                                        ></v-select>
                                                        <b-form-invalid-feedback
                                                            id="currency-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- account -->
                                            <b-col md="6">
                                                <!-- <b-col md="6"> -->
                                                <validation-provider
                                                    name="Amount"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <!-- currencies[account.currency ?? 0].code -->
                                                    <!-- currencies[
                                                        currentCurrencyIndex
                                                    ].code -->
                                                    <b-form-group
                                                        :label="
                                                            $t('Amount') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <b-input-group
                                                            :append="
                                                                loan.currency
                                                            "
                                                        >
                                                            <b-form-input
                                                                :placeholder="
                                                                    $t(
                                                                        'Enter_Amount'
                                                                    )
                                                                "
                                                                :state="
                                                                    getValidationState(
                                                                        validationContext
                                                                    )
                                                                "
                                                                aria-describedby="amount-feedback"
                                                                label="Amount"
                                                                v-model="
                                                                    loan.amount
                                                                "
                                                            ></b-form-input>
                                                        </b-input-group>
                                                        <b-form-invalid-feedback
                                                            id="Rate-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- Details -->
                                            <b-col md="12" sm="12">
                                                <validation-provider
                                                    name="Details"
                                                    :rules="{ required: false }"
                                                 v-slot="{
                                                            valid,
                                                            errors,
                                                        }">
                                                    <b-form-group
                                                        :label="$t('Details')"
                                                    >
                                                        <textarea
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
                                                                loan.detail
                                                            "
                                                            rows="4"
                                                            class="form-control"
                                                            :placeholder="
                                                                $t('Afewwords')
                                                            "
                                                        ></textarea>
                                                        <b-form-invalid-feedback
                                                            >{{
                                                                errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <b-col md="12" class="mt-3">
                                                <b-button
                                                    variant="primary"
                                                    type="submit"
                                                    :disabled="SubmitProcessing"
                                                    >{{
                                                        $t("submit")
                                                    }}</b-button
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
                                            </b-col>
                                        </b-row>
                                    </b-form>
                                </b-modal>
                            </validation-observer>
                        </b-tab>

                        <!-- PaymentReceived Table -->
                        <b-tab :title="$t('Payment_Received')">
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
                                    enabled: true,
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
                                <template v-slot:selected-row-actions>
                                <div>
                                    <button
                                        class="btn btn-danger btn-sm"
                                        @click="delete_by_selectedPaymentReceived()"
                                    >
                                        {{ $t("Del") }}
                                    </button>
                                </div>
                                </template>
                                <template v-slot:table-actions>
                                <div class="mt-2 mb-3">
                                    <b-button
                                        type="button"
                                        class="btn-sm btn btn-primary btn-icon m-1"
                                        @click="New_LoanPaymentReceived()"
                                    >
                                        <span class="ul-btn__icon">
                                            <i class="i-Add"></i>
                                        </span>
                                        <span class="ul-btn__text ml-1">{{
                                            $t("Add")
                                        }}</span>
                                    </b-button>
                                </div>
                                </template>

                                <template v-slot:table-row="props">
                                    <span
                                        v-if="props.column.field == 'actions'"
                                    >
                                        <a
                                            @click="
                                                Edit_LoanPaymentReceived(
                                                    props.row
                                                )
                                            "
                                            title="Edit"
                                            v-b-tooltip.hover
                                        >
                                            <i
                                                class="i-Edit text-25 text-success"
                                            ></i>
                                        </a>
                                        <a
                                            title="Delete"
                                            v-b-tooltip.hover
                                            @click="
                                                Remove_LoanPaymentReceived(
                                                    props.row.id
                                                )
                                            "
                                        >
                                            <i
                                                class="i-Close-Window text-25 text-danger"
                                            ></i>
                                        </a>
                                    </span>
                                </template>
                            </vue-good-table>

                            <validation-observer
                                ref="create_account_received"
                            >
                                <b-modal
                                    hide-footer
                                    size="lg"
                                    id="New_LoanPaymentReceived"
                                    :title="editmode ? $t('Edit') : $t('Add')"
                                >
                                    <b-form
                                        @submit.prevent="
                                            Submit_LoanPaymentReceived
                                        "
                                    >
                                        <b-row>
                                           
                                            <!-- date  -->
                                            <b-col lg="6" md="6" sm="12">
                                                <validation-provider
                                                    name="date"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="
                                                            $t('date') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <b-form-input
                                                            :state="
                                                                getValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            aria-describedby="date-feedback"
                                                            type="date"
                                                            v-model="loan.date"
                                                        ></b-form-input>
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
                                            <b-col md="6" class="mb-3">
                                                <b-form-group
                                                    :label="$t('Person_Type') + ' *'"
                                                >
                                                    <v-select
                                                        v-model="selectedPersonType"
                                                        :options="personTypeOptions"
                                                        :reduce="(option) => option.value"
                                                        :clearable="false"
                                                        :placeholder="$t('Select_Person_Type')"
                                                        @input="onPersonTypeChange"
                                                    />
                                                </b-form-group>
                                            </b-col>
                                            <!-- loanPeople -->
                                            <b-col md="6" class="mb-3">
                                                <validation-provider
                                                    name="loanPeople"
                                                    :rules="{ required: true }"
                                                 v-slot="{
                                                            valid,
                                                            errors,
                                                        }">
                                                    <b-form-group
                                                        :label="
                                                            $t('PERSON') +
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
                                                                loan.loanPeople
                                                            "
                                                            :reduce="
                                                                (label) =>
                                                                    label.value
                                                            "
                                                            :disabled="editmode"
                                                            :placeholder="
                                                               $t(
                                                                    'Choose_People'
                                                                )
                                                            "
                                                            :options="
                                                                filteredLoanPeopleOptions.map(
                                                                    (
                                                                        loanPeople
                                                                    ) => ({
                                                                        label: loanPeople.name,
                                                                        value: loanPeople.id,
                                                                    })
                                                                )
                                                            "
                                                        />
                                                        <b-form-invalid-feedback
                                                            >{{
                                                                errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- class="mr-2" -->
                                            <b-col md="6">
                                                <validation-provider
                                                    name="moneyAccount"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <b-form-group
                                                        :label="
                                                            $t('MoneyAccount') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <!-- :reduce="label => label.value" -->
                                                        <v-select
                                                            :placeholder="
                                                                $t(
                                                                    'Choose_MoneyAccount'
                                                                )
                                                            "
                                                            v-model="
                                                                loan.account_id
                                                            "
                                                            :disabled="editmode"
                                                            :options="
                                                                moneyAccounts.map(
                                                                    (
                                                                        account
                                                                    ) => ({
                                                                        label: account.name,
                                                                        value: account.id,
                                                                    })
                                                                )
                                                            "
                                                            :reduce="
                                                                (account) =>
                                                                    account.value
                                                            "
                                                            :state="
                                                                getValidationState(
                                                                    validationContext
                                                                )
                                                            "
                                                            @input="
                                                                handleChangeCurrency
                                                            "
                                                            aria-describedby="currency-feedback"
                                                        ></v-select>
                                                        <b-form-invalid-feedback
                                                            id="currency-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- account -->
                                            <b-col md="6">
                                                <!-- <b-col md="6"> -->
                                                <validation-provider
                                                    name="Amount"
                                                    :rules="{ required: true }"
                                                    v-slot="validationContext"
                                                >
                                                    <!-- currencies[account.currency ?? 0].code -->
                                                    <!-- currencies[
                                                        currentCurrencyIndex
                                                    ].code -->
                                                    <b-form-group
                                                        :label="
                                                            $t('Amount') +
                                                            ' ' +
                                                            '*'
                                                        "
                                                    >
                                                        <b-input-group
                                                            :append="
                                                                loan.currency
                                                            "
                                                        >
                                                            <b-form-input
                                                                :placeholder="
                                                                    $t(
                                                                        'Enter_Amount'
                                                                    )
                                                                "
                                                                :state="
                                                                    getValidationState(
                                                                        validationContext
                                                                    )
                                                                "
                                                                aria-describedby="amount-feedback"
                                                                label="Amount"
                                                                v-model="
                                                                    loan.amount
                                                                "
                                                            ></b-form-input>
                                                        </b-input-group>
                                                        <b-form-invalid-feedback
                                                            id="Rate-feedback"
                                                            >{{
                                                                validationContext
                                                                    .errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <!-- Details -->
                                            <b-col md="12" sm="12">
                                                <validation-provider
                                                    name="Details"
                                                    :rules="{ required: false }"
                                                 v-slot="{
                                                            valid,
                                                            errors,
                                                        }">
                                                    <b-form-group
                                                        :label="$t('Details')"
                                                    >
                                                        <textarea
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
                                                                loan.detail
                                                            "
                                                            rows="4"
                                                            class="form-control"
                                                            :placeholder="
                                                                $t('Afewwords')
                                                            "
                                                        ></textarea>
                                                        <b-form-invalid-feedback
                                                            >{{
                                                                errors[0]
                                                            }}</b-form-invalid-feedback
                                                        >
                                                    </b-form-group>
                                                </validation-provider>
                                            </b-col>

                                            <b-col md="12" class="mt-3">
                                                <b-button
                                                    variant="primary"
                                                    type="submit"
                                                    :disabled="SubmitProcessing"
                                                    >{{
                                                        $t("submit")
                                                    }}</b-button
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
                                            </b-col>
                                        </b-row>
                                    </b-form>
                                </b-modal>
                            </validation-observer>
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
            selectedIds: [],
            totalRows: "",

            currencies: [],
            loanPeoples: [],
            LoanPaymentSents: [],
            moneyAccounts: [],
            selectedPersonType: "customer",
            peopleSuggestionMap: {
                customer: [],
                supplier: [],
                employee: [],
                user: [],
                other: [],
            },
            peopleByType: {
                customer: [],
                supplier: [],
                employee: [],
                user: [],
            },
            loan: {
                id: "",
                date: "",
                amount: "",
                account_id: "",
                currency: "USD",
                loanPeople: "",
                detail: "",
            },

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
            return this.LoanPaymentSents.map((row) => ({
                ...row,
                amountWithCurrency: `${row.amount}  (${
                    (
                        this.loanPeoples.find(
                            (singleLoan) =>
                                String(singleLoan.id) ===
                                String(row.loan_people_id)
                        ) || {}
                    ).currency || ""
                })`,
            }));
        },

        processedDataPaymentReceived() {
            return this.LoanPaymentReceived.map((row) => ({
                ...row,
                amountWithCurrency: `${row.amount}  (${
                    (
                        this.loanPeoples.find(
                            (singleLoan) =>
                                String(singleLoan.id) ===
                                String(row.loan_people_id)
                        ) || {}
                    ).currency || ""
                })`,
            }));
        },

        personTypeOptions() {
            const preferredTypes = [
                "customer",
                "supplier",
                "employee",
                "user",
            ];
            const typesFromPeople = (this.loanPeoples || [])
                .map((person) => (person && person.type ? String(person.type) : ""))
                .map((type) => type.trim().toLowerCase())
                .filter((type) => type !== "");

            const availableTypes = [...preferredTypes, ...typesFromPeople];

            return Array.from(new Set(availableTypes)).map((type) => ({
                label: this.formatPersonTypeLabel(type),
                value: type,
            }));
        },

        filteredLoanPeopleOptions() {
            if (
                this.editmode &&
                this.loan &&
                this.loan.loanPeople !== "" &&
                this.loan.loanPeople !== null &&
                this.loan.loanPeople !== undefined &&
                Array.isArray(this.loanPeoples)
            ) {
                const selectedPerson = this.loanPeoples.find(
                    (person) =>
                        String(person.id) === String(this.loan.loanPeople)
                );
                if (selectedPerson) {
                    return [selectedPerson];
                }
            }

            const selectedType =
                this.selectedPersonType || this.getDefaultPersonType();

            if (this.isExternalPersonType(selectedType)) {
                const people = this.peopleByType
                    ? this.peopleByType[selectedType]
                    : [];
                return Array.isArray(people) ? people : [];
            }

            if (!Array.isArray(this.loanPeoples)) {
                return [];
            }

            return this.loanPeoples.filter(
                (person) => this.resolveLoanPersonType(person) === selectedType
            );
        },

        columns() {
            return [
                {
                    label: this.$t("DATE"),
                    field: "payment_date",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("PERSON"),
                    field: "loan_people",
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
                    label: this.$t("Action"),
                    field: "actions",
                    html: true,
                    tdClass: "text-right",
                    thClass: "text-right",
                    sortable: false,
                },
            ];
        },

        // payment Received
        columnsPaymentReceived() {
            return [
                {
                    label: this.$t("DATE"),
                    field: "payment_date",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("PERSON"),
                    field: "loan_people",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("RECEIVED"),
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
                    label: this.$t("Action"),
                    field: "actions",
                    html: true,
                    tdClass: "text-right",
                    thClass: "text-right",
                    sortable: false,
                },
            ];
        },
    },

    methods: {
        normalizeCollection(payload) {
            if (Array.isArray(payload)) {
                return payload;
            }
            if (payload && Array.isArray(payload.data)) {
                return payload.data;
            }
            return [];
        },

        normalizeSuggestionMap(payload) {
            const normalizeNames = (names) => {
                if (!Array.isArray(names)) {
                    return [];
                }

                return Array.from(
                    new Set(
                        names
                            .map((name) => this.normalizeNameValue(name))
                            .filter((name) => name !== "")
                    )
                );
            };

            const defaults = {
                customer: [],
                supplier: [],
                employee: [],
                user: [],
                other: [],
            };

            if (!payload || typeof payload !== "object") {
                return defaults;
            }

            return Object.keys({ ...defaults, ...payload }).reduce(
                (result, key) => {
                    result[key] = normalizeNames(payload[key] || defaults[key]);
                    return result;
                },
                {}
            );
        },

        normalizePeopleByType(payload) {
            if (!payload || typeof payload !== "object") {
                return null;
            }

            const defaults = {
                customer: [],
                supplier: [],
                employee: [],
                user: [],
            };

            return Object.keys(defaults).reduce((result, key) => {
                result[key] = Array.isArray(payload[key])
                    ? payload[key]
                    : defaults[key];
                return result;
            }, {});
        },

        normalizeNameValue(name) {
            return String(name || "").trim().toLowerCase();
        },

        resolveLoanPersonType(person) {
            if (person && person.type) {
                return String(person.type).trim().toLowerCase();
            }
            return this.inferPersonTypeByName(person ? person.name : "");
        },

        formatPersonTypeLabel(type) {
            const labels = {
                customer: this.$t("Customer"),
                supplier: this.$t("Supplier"),
                employee: this.$t("Employee"),
                user: this.$t("User"),
                other: this.$t("Other"),
            };

            if (labels[type]) {
                return labels[type];
            }

            return String(type || "")
                .replace(/[_-]+/g, " ")
                .replace(/\b\w/g, (char) => char.toUpperCase());
        },

        getDefaultPersonType() {
            return this.personTypeOptions.length
                ? this.personTypeOptions[0].value
                : "customer";
        },

        isExternalPersonType(type) {
            const normalized = String(type || "").trim().toLowerCase();
            return ["customer", "supplier", "user", "employee"].includes(
                normalized
            );
        },

        inferPersonTypeByName(name) {
            const targetName = this.normalizeNameValue(name);

            if (!targetName) {
                return this.getDefaultPersonType();
            }

            for (const option of this.personTypeOptions) {
                if (option.value === "other") {
                    continue;
                }

                if (
                    (this.peopleSuggestionMap[option.value] || []).some(
                        (item) => this.normalizeNameValue(item) === targetName
                    )
                ) {
                    return option.value;
                }
            }

            const isKnownName = Object.values(this.peopleSuggestionMap || {})
                .flat()
                .some(
                    (item) => this.normalizeNameValue(item) === targetName
                );

            if (
                !isKnownName &&
                this.personTypeOptions.some(
                    (option) => option.value === "other"
                )
            ) {
                return "other";
            }

            return this.getDefaultPersonType();
        },

        onPersonTypeChange(value) {
            this.selectedPersonType = value || this.getDefaultPersonType();
            this.loan.loanPeople = "";
        },

        normalizeLookupList(payload, candidateKeys = []) {
            const unwrap = (value) => {
                if (Array.isArray(value)) {
                    return value;
                }

                if (!value || typeof value !== "object") {
                    return null;
                }

                if (Array.isArray(value.data)) {
                    return value.data;
                }

                if (Array.isArray(value.items)) {
                    return value.items;
                }

                if (Array.isArray(value.results)) {
                    return value.results;
                }

                if (Array.isArray(value.rows)) {
                    return value.rows;
                }

                return null;
            };

            const direct = unwrap(payload);
            if (direct) {
                return direct;
            }

            if (!payload || typeof payload !== "object") {
                return [];
            }

            for (const key of candidateKeys) {
                const found = unwrap(payload[key]);
                if (found) {
                    return found;
                }
            }

            if (payload.data && typeof payload.data === "object") {
                const nestedDirect = unwrap(payload.data);
                if (nestedDirect) {
                    return nestedDirect;
                }

                for (const key of candidateKeys) {
                    const found = unwrap(payload.data[key]);
                    if (found) {
                        return found;
                    }
                }
            }

            return [];
        },

        normalizeMoneyAccountOptions(accounts) {
            return accounts
                .map((account) => {
                    const attributes =
                        account &&
                        account.attributes &&
                        typeof account.attributes === "object"
                            ? account.attributes
                            : {};
                    const accountId =
                        account && account.id !== undefined
                            ? account.id
                            : account && account.ID !== undefined
                            ? account.ID
                            : account && account.Id !== undefined
                            ? account.Id
                            : attributes.id !== undefined
                            ? attributes.id
                            : "";
                    const accountName =
                        account && account.name !== undefined
                            ? account.name
                            : account && account.Name !== undefined
                            ? account.Name
                            : account && account.account_name !== undefined
                            ? account.account_name
                            : attributes.name !== undefined
                            ? attributes.name
                            : "";
                    const accountCurrency =
                        account && account.currency !== undefined
                            ? account.currency
                            : account && account.code !== undefined
                            ? account.code
                            : account && account.currency_code !== undefined
                            ? account.currency_code
                            : attributes.currency !== undefined
                            ? attributes.currency
                            : attributes.code !== undefined
                            ? attributes.code
                            : "";

                    return {
                        ...account,
                        id: accountId,
                        name: String(accountName),
                        currency: String(accountCurrency),
                    };
                })
                .filter(
                    (account) =>
                        account.id !== "" && account.name.trim() !== ""
                );
        },

        async loadLoanPeopleOptions() {
            try {
                const response = await axios.get(
                    "loanPeople?page=1&SortField=id&SortType=desc&search=&limit=500"
                );
                const payload = response && response.data ? response.data : {};
                const loanPeopleOptions = this.normalizeLookupList(payload, [
                    "loanPeople",
                    "loan_people",
                ]);

                if (loanPeopleOptions.length > 0) {
                    this.loanPeoples = this.normalizeCollection(
                        loanPeopleOptions
                    );
                }
                this.peopleSuggestionMap = this.normalizeSuggestionMap(
                    payload.peopleSuggestions || payload.people_suggestions
                );
                const normalizedPeopleByType = this.normalizePeopleByType(
                    payload.peopleByType || payload.people_by_type
                );
                if (normalizedPeopleByType) {
                    this.peopleByType = normalizedPeopleByType;
                }
                if (
                    !this.personTypeOptions.some(
                        (option) => option.value === this.selectedPersonType
                    )
                ) {
                    this.selectedPersonType = this.getDefaultPersonType();
                }
            } catch (error) {}
        },

        async openPaymentFromRoute() {
            const query =
                (this.$route && this.$route.query) ? this.$route.query : {};
            const rawPersonId =
                query.payPersonId ||
                query.pay_person_id ||
                query.personId ||
                query.person_id;

            if (!rawPersonId) {
                return;
            }

            const mode = String(query.mode || "sent").trim().toLowerCase();
            const isReceived =
                mode === "received" || mode === "receive" || mode === "in";
            const requestedType = String(
                query.payType || query.type || ""
            )
                .trim()
                .toLowerCase();

            const numericId = Number(rawPersonId);
            const normalizedId = Number.isNaN(numericId)
                ? rawPersonId
                : numericId;

            this.reset_Form();
            this.editmode = false;

            if (isReceived) {
                if (this.$refs.create_account_received) {
                    this.$refs.create_account_received.reset();
                }
            } else if (this.$refs.create_account) {
                this.$refs.create_account.reset();
            }

            await this.loadLoanPeopleOptions();

            const selectedPerson = (this.loanPeoples || []).find(
                (person) => String(person.id) === String(normalizedId)
            );

            let resolvedType = requestedType;
            if (
                !resolvedType ||
                !this.personTypeOptions.some(
                    (option) => option.value === resolvedType
                )
            ) {
                resolvedType = this.resolveLoanPersonType(selectedPerson);
            }

            if (!resolvedType) {
                resolvedType = this.getDefaultPersonType();
            }

            this.selectedPersonType = resolvedType;
            this.loan.loanPeople = selectedPerson
                ? selectedPerson.id
                : normalizedId;
            if (selectedPerson && selectedPerson.currency) {
                this.loan.currency = selectedPerson.currency;
            }

            const modalId = isReceived
                ? "New_LoanPaymentReceived"
                : "New_LoanPaymentSent";
            const showModal = () => {
                this.$bvModal.show(modalId);
            };

            if (this.isLoading) {
                const unwatch = this.$watch("isLoading", (value) => {
                    if (!value) {
                        this.$nextTick(showModal);
                        unwatch();
                    }
                });
            } else {
                this.$nextTick(showModal);
            }
        },

        handleChangeCurrency(moneyAccountId) {
            const selectedAccount = this.moneyAccounts.find(
                (account) =>
                    String(account.id) === String(moneyAccountId)
            );

            this.loan.currency = selectedAccount
                ? selectedAccount.currency || this.loan.currency
                : this.loan.currency;

            // this.currentCurrencyIndex = index;
            // Now 'index' contains the index of the currency, or -1 if not found
        },

        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_LoanPayment(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_LoanPayment(1);
            }
        },

        //---- Event Select Rows
        selectionChanged({ selectedRows }) {
            this.selectedIds = [];
            selectedRows.forEach((row, index) => {
                this.selectedIds.push(row.id);
            });
        },

        //---- Event on SortChange
        onSortChange(params) {
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: params[0].field,
                },
            });
            this.Get_LoanPayment(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_LoanPayment(this.serverParams.page);
        },

        //---- Validation State Form
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------------- Submit Validation Create & Edit Currency
        isLoanFormFilled() {
            const hasDate = !!this.loan.date;
            const hasPerson =
                this.loan.loanPeople !== "" &&
                this.loan.loanPeople !== null &&
                this.loan.loanPeople !== undefined;
            const hasAccount =
                this.loan.account_id !== "" &&
                this.loan.account_id !== null &&
                this.loan.account_id !== undefined;
            const hasAmount =
                this.loan.amount !== "" &&
                this.loan.amount !== null &&
                this.loan.amount !== undefined &&
                parseFloat(this.loan.amount) > 0;

            return hasDate && hasPerson && hasAccount && hasAmount;
        },

        Submit_LoanPaymentSent() {
            const isFilled = this.isLoanFormFilled();
            if (!isFilled) {
                this.$refs.create_account.validate();
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (this.$refs.create_account) {
                this.$refs.create_account.reset();
            }

            if (!this.editmode) {
                this.Create_LoanPaymentSent();
            } else {
                this.Update_LoanPaymentSent();
            }
        },

        Submit_LoanPaymentReceived() {

            const isFilled = this.isLoanFormFilled();
            if (!isFilled) {
                this.$refs.create_account_received.validate();
                this.makeToast(
                    "danger",
                    this.$t("Please_fill_the_form_correctly"),
                    this.$t("Failed")
                );
                return;
            }

            if (this.$refs.create_account_received) {
                this.$refs.create_account_received.reset();
            }

            if (!this.editmode) {
                this.Create_LoanPaymentReceived();
            } else {
                this.Update_LoanPaymentReceived();
            }
        },
        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        //------------------------------ Modal (create Currency) -------------------------------\\
        New_LoanPaymentSent() {
            this.reset_Form();
            this.editmode = false;
            this.selectedPersonType = this.getDefaultPersonType();
            if (this.$refs.create_account) {
                this.$refs.create_account.reset();
            }
            this.loadLoanPeopleOptions().finally(() => {
                this.$bvModal.show("New_LoanPaymentSent");
            });
        },

        New_LoanPaymentReceived() {
            this.reset_Form();
            this.editmode = false;
            this.selectedPersonType = this.getDefaultPersonType();
            if (this.$refs.create_account_received) {
                this.$refs.create_account_received.reset();
            }
            this.loadLoanPeopleOptions().finally(() => {
                this.$bvModal.show("New_LoanPaymentReceived");
            });
        },

        //------------------------------ Modal (Update Currency) -------------------------------\\
        Edit_LoanPaymentSent(loan) {
            // this.Get_LoanPayment(this.serverParams.page);
            this.reset_Form();
            this.loan.date = loan.payment_date;
            this.loan.loanPeople = loan.loan_people_id;
            this.loan.detail = loan.details;
            this.loan.account_id = loan.money_account_id;
            this.loan.amount = loan.amount;
            this.loan.id = loan.id;
            const selectedLoanPerson = this.loanPeoples.find(
                (singleLoan) =>
                    String(singleLoan.id) === String(loan.loan_people_id)
            );
            this.loan.currency = selectedLoanPerson
                ? selectedLoanPerson.currency
                : this.loan.currency;
            this.selectedPersonType =
                this.resolveLoanPersonType(selectedLoanPerson);

            this.editmode = true;
            // console.log(this.loan, this.loanPeoples);

            this.$bvModal.show("New_LoanPaymentSent");
        },


        Edit_LoanPaymentReceived(loan) {
            // this.Get_LoanPayment(this.serverParams.page);
            this.reset_Form();
            this.loan.date = loan.payment_date;
            this.loan.loanPeople = loan.loan_people_id;
            this.loan.detail = loan.details;
            this.loan.account_id = loan.money_account_id;
            this.loan.amount = loan.amount;
            this.loan.id = loan.id;
            const selectedLoanPerson = this.loanPeoples.find(
                (singleLoan) =>
                    String(singleLoan.id) === String(loan.loan_people_id)
            );
            this.loan.currency = selectedLoanPerson
                ? selectedLoanPerson.currency
                : this.loan.currency;
            this.selectedPersonType =
                this.resolveLoanPersonType(selectedLoanPerson);

            this.editmode = true;
            // console.log(this.loan, this.loanPeoples);

            this.$bvModal.show("New_LoanPaymentReceived");
        },

        //--------------------------Get ALL LoanPaymentSents ---------------------------\\

        Get_LoanPayment(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    // "money_accounts")
                    "loanPaymentSent?page=" +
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
                    const data = response && response.data ? response.data : {};

                    this.loanPeoples = this.normalizeCollection(
                        data.loanPeople
                    );
                    this.peopleSuggestionMap = this.normalizeSuggestionMap(
                        data.peopleSuggestions
                    );
                    const normalizedPeopleByType = this.normalizePeopleByType(
                        data.peopleByType || data.people_by_type
                    );
                    if (normalizedPeopleByType) {
                        this.peopleByType = normalizedPeopleByType;
                    }
                    this.moneyAccounts = this.normalizeMoneyAccountOptions(
                        this.normalizeLookupList(data, [
                            "moneyAccounts",
                            "money_accounts",
                            "moneyAccount",
                            "money_account",
                        ])
                    );
                    this.LoanPaymentSents = this.normalizeCollection(
                        data.paymentSent
                    );
                    this.LoanPaymentReceived = this.normalizeCollection(
                        data.paymentReceived
                    );
                    if (
                        !this.personTypeOptions.some(
                            (option) => option.value === this.selectedPersonType
                        )
                    ) {
                        this.selectedPersonType =
                            this.getDefaultPersonType();
                    }
                    // this.LoanPaymentSents = response.data.money_accounts;
                    // this.currencies = response.data.currencies;
                    this.totalRows = 10;
                    this.currentCurrencyIndex = 0;

                    // console.log(this.LoanPaymentSents);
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

        //----------------------------------Create new currency ----------------\\
        Create_LoanPaymentSent() {
            this.SubmitProcessing = true;
            axios
                .post("loanPaymentSent", {
                    loan: this.loan,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPaymentSent");

                    this.makeToast(
                        "success",
                        this.$t("Create.TitleLoanPaymentSent"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;

                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },


        // payment received
        Create_LoanPaymentReceived() {
            this.SubmitProcessing = true;
            axios
                .post("loanPaymentReceived", {
                    loan: this.loan,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPaymentReceived");

                    this.makeToast(
                        "success",
                        this.$t("Create.TitleLoanPaymentReceived"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;

                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },
        //---------------------------------- Update Currency ----------------\\
        Update_LoanPaymentSent() {
            this.SubmitProcessing = true;
            // console.log();
            axios
                .put("loanPaymentSent/" + this.loan.id, {
                    loan: this.loan,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPaymentSent");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleLoanPaymentSent"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        Update_LoanPaymentReceived() {
            this.SubmitProcessing = true;
            // console.log();
            axios
                .put("loanPaymentReceived/" + this.loan.id, {
                    loan: this.loan,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPaymentReceived");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleLoanPaymentSent"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //--------------------------- reset Form ----------------\\

        reset_Form() {
            this.loan = {
                date: "",
                amount: "",
                account_id: "",
                currency: "USD",
                loanPeople: "",
                detail: "",
            };
        },

        //--------------------------- Remove Money Account----------------\\
        Remove_LoanPaymentSent(id) {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    axios
                        .delete("loanPaymentSent/" + id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPaymentSent"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPaymentSent");
                        })
                        .catch(() => {
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },


        Remove_LoanPaymentReceived(id) {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    axios
                        .delete("loanPaymentReceived/" + id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPaymentSent"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPaymentSent");
                        })
                        .catch(() => {
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },

        //---- Delete currency by selection

        delete_by_selected() {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    // Start the progress bar.
                    NProgress.start();
                    NProgress.set(0.1);
                    axios
                        .post("loanPaymentSent/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPaymentSent"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPaymentSent");
                        })
                        .catch(() => {
                            // Complete the animation of theprogress bar.
                            setTimeout(() => NProgress.done(), 500);
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },

        delete_by_selectedPaymentReceived(){
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    // Start the progress bar.
                    NProgress.start();
                    NProgress.set(0.1);
                    axios
                        .post("loanPaymentReceived/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPaymentSent"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPaymentReceived");
                        })
                        .catch(() => {
                            // Complete the animation of theprogress bar.
                            setTimeout(() => NProgress.done(), 500);
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });

        }
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_LoanPayment(1);
        this.openPaymentFromRoute();

        Fire.$on("Event_LoanPaymentSent", () => {
            setTimeout(() => {
                this.Get_LoanPayment(this.serverParams.page);
                this.$bvModal.hide("New_LoanPaymentSent");
            }, 500);
        });

        

        Fire.$on("Delete_LoanPaymentSent", () => {
            setTimeout(() => {
                this.Get_LoanPayment(this.serverParams.page);
            }, 500);
        });


        // ----------------------------------------------------------------==================================----------------------------------------------------------------
        Fire.$on("Event_LoanPaymentReceived", () => {
            setTimeout(() => {
                this.Get_LoanPayment(this.serverParams.page);
                this.$bvModal.hide("New_LoanPaymentReceived");
            }, 500);
        });

        

        Fire.$on("Delete_LoanPaymentReceived", () => {
            setTimeout(() => {
                this.Get_LoanPayment(this.serverParams.page);
            }, 500);
        });
    },
};
</script>

<style>
.loan-page .loan-table-shell {
    overflow: visible;
    background: transparent !important;
    box-shadow: none !important;
    border: 0 !important;
}

.loan-page .loan-table-shell::before {
    display: none !important;
}

.loan-page .loan-tabs {
    background: transparent;
}

.loan-page .loan-tabs > .card-header,
.loan-page .loan-tabs > .nav-tabs,
.loan-page .loan-tabs .nav-tabs {
    width: fit-content;
    max-width: 100%;
    margin: 0 0 1rem;
    padding: 0.35rem;
    border: 1px solid rgba(148, 163, 184, 0.18);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.72);
    box-shadow: 0 16px 32px -28px rgba(15, 23, 42, 0.22);
}

.loan-page .loan-tabs .nav-link {
    min-height: 36px;
    padding: 0.45rem 0.9rem;
    font-size: 0.84rem;
    line-height: 1.1;
    border-radius: 12px;
}

.loan-page .loan-tabs-content,
.loan-page .loan-tabs .tab-content,
.loan-page .loan-tabs .card-body {
    padding: 0 !important;
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
}

.loan-page .loan-tabs .tab-pane {
    padding-top: 0.15rem;
}

body.dark-theme .loan-page .loan-tabs > .card-header,
body.dark-theme .loan-page .loan-tabs > .nav-tabs,
body.dark-theme .loan-page .loan-tabs .nav-tabs {
    background: var(--app-surface) !important;
    border-color: var(--app-border) !important;
    box-shadow: 0 16px 32px -28px rgba(2, 6, 23, 0.6);
}

body.dark-theme .loan-page .loan-tabs .nav-link {
    background: transparent !important;
    color: var(--app-text-muted) !important;
}

body.dark-theme .loan-page .loan-tabs .nav-link.active,
body.dark-theme .loan-page .loan-tabs .nav-link:focus,
body.dark-theme .loan-page .loan-tabs .nav-link:hover {
    background: var(--app-surface-tint) !important;
    color: var(--app-text) !important;
}

@media (max-width: 575.98px) {
    .loan-page .loan-tabs > .card-header,
    .loan-page .loan-tabs > .nav-tabs,
    .loan-page .loan-tabs .nav-tabs {
        width: 100%;
    }

    .loan-page .loan-tabs .nav-link {
        width: 100%;
        justify-content: center;
        text-align: center;
    }
}
</style>


