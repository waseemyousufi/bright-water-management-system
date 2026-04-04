<template>
    <div class="main-content">
        <breadcumb :page="$t('LoanPeople')" :folder="$t('Settings')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>
        <b-card class="wrapper" v-if="!isLoading">
            <vue-good-table
                mode="remote"
                :columns="columns"
                :search-options="{
                    enabled: true,
                    placeholder: 'search table',
                }"
                :totalRows="totalRows"
                :rows="LoanPeoples"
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
                        @click="New_LoanPeople()"
                        type="button"
                        class="btn-sm btn btn-primary btn-icon m-1"
                    >
                        <span class="ul-btn__icon">
                            <i class="i-Add"></i>
                        </span>
                        <span class="ul-btn__text ml-1">{{ $t("Add") }}</span>
                    </b-button>
                </div>
                </template>

                <template v-slot:table-row="props">
                    <span v-if="props.column.field == 'actions'">
                        <a
                            @click="Edit_LoanPeople(props.row)"
                            title="Edit"
                            v-b-tooltip.hover
                        >
                            <i class="i-Edit text-25 text-success"></i>
                        </a>
                        <a
                            title="Delete"
                            v-b-tooltip.hover
                            @click="Remove_LoanPeople(props.row.id)"
                        >
                            <i class="i-Close-Window text-25 text-danger"></i>
                        </a>
                        <button
                            class="btn btn-sm btn-info ml-2 px-3 py-2"
                            type="button"
                            @click="Open_PaymentSent(props.row)"
                            v-b-tooltip.hover
                            :title="$t('Payment_Sent')"
                        >
                            <span aria-hidden="true" class="text-16">&#8593;</span>
                        </button>
                        <button
                            class="btn btn-sm btn-warning ml-2 px-3 py-2"
                            type="button"
                            @click="Open_PaymentReceived(props.row)"
                            v-b-tooltip.hover
                            :title="$t('Payment_Received')"
                        >
                            <span aria-hidden="true" class="text-16">&#8595;</span>
                        </button>
                    </span>
                </template>
            </vue-good-table>
        </b-card>
        <validation-observer ref="create_account">
            <b-modal
                hide-footer
                size="lg"
                id="New_LoanPeople"
                :title="editmode ? $t('Edit') : $t('Add')"
            >
                <b-form @submit.prevent="Submit_LoanPeople">
                    <b-row>
                        <b-col md="6">
                            <b-form-group label="People Type *">
                                <v-select
                                    v-model="selectedPersonType"
                                    :options="personTypeOptions"
                                    :reduce="(option) => option.value"
                                    :clearable="false"
                                    :placeholder="'Select People Type'"
                                    @input="onPersonTypeChange"
                                ></v-select>
                            </b-form-group>
                        </b-col>

                        <!--  LoanPeople  name-->
                        <b-col md="6">
                            <validation-provider
                                ref="loanPeopleNameProvider"
                                name="name"
                                :rules="{ required: true, min: 3 }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('Name') + ' ' + '*'"
                                >
                                <b-form-input
                                        :placeholder="
                                            $t('Enter_name')
                                        "
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="Name-feedback"
                                        label="Name"
                                        list="loan-people-name-suggestions"
                                        v-model.trim="loanPeople.name"
                                        @input="validationContext.validate($event)"
                                ></b-form-input>
                                    <datalist id="loan-people-name-suggestions">
                                        <option
                                            v-for="personName in currentNameSuggestions"
                                            :key="`${selectedPersonType}-${personName}`"
                                            :value="personName"
                                        ></option>
                                    </datalist>
                                    <b-form-invalid-feedback
                                        id="Name-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- loanPeople -->
                        <b-col md="6">
                            <!-- <b-col md="6"> -->
                            <validation-provider
                                name="Amount"
                                :rules="{ required: false }"
                                v-slot="validationContext"
                            >
                            <!-- currencies[currentCurrencyIndex] -->
                                                <!-- .code -->
                                <!-- currencies[loanPeople.currency ?? 0].code -->
                                <b-form-group :label="$t('phoneNumber') ">
                                    <!-- <b-input-group
                                        append="
                                           
                                        "
                                    > -->
                                        <b-form-input
                                            :placeholder="$t('Enter_phoneNumber')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="phoneNumber-feedback"
                                            label="phoneNumber"
                                            v-model="loanPeople.phone_number"
                                        ></b-form-input>
                                    <!-- </b-input-group> -->
                                    <!-- <b-form-invalid-feedback
                                        id="Rate-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    > -->
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- v-model="" -->
                        <!-- class="mr-2" -->
                        <b-col md="6">
                            <validation-provider
                                ref="loanPeopleCurrencyProvider"
                                name="Currency"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('currency') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                        :placeholder="$t('Choose_Currency')"
                                        v-model="loanPeople.currency_id"
                                        :disabled="editmode"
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
                                        :options="
                                            currencies.map((currency) => ({
                                                label: currency.name,
                                                value: currency.id,
                                            }))
                                        "
                                        :reduce="(currency) => currency.value"
                                        @input="(val) => { handleChangeCurrency(val); validationContext.validate(val); }"
                                        aria-describedby="currency-feedback"
                                    ></v-select>
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>
                        <b-col md="12">
                            <validation-provider
                                name="loanPeople email"
                                :rules="{ required: false, min: 3 }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('email') "
                                >
                                    <b-form-input
                                        :placeholder="
                                            $t('Enter_email')
                                        "
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="email-feedback"
                                        label="Email"
                                        v-model="loanPeople.email"
                                    ></b-form-input>
                                    <!-- <b-form-invalid-feedback
                                        id="Email-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    > -->
                                </b-form-group>
                            </validation-provider>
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

        <validation-observer ref="create_payment_sent">
            <b-modal
                hide-footer
                size="lg"
                id="New_LoanPaymentSent"
                :title="$t('Payment_Sent')"
            >
                <b-form @submit.prevent="Submit_LoanPaymentSent">
                    <b-row>
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="date"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('date') + ' ' + '*'">
                                    <b-form-input
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="date-feedback"
                                        type="date"
                                        v-model="loan.date"
                                        @input="
                                            validationContext.validate($event)
                                        "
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

                        <b-col md="6" class="mb-3">
                            <b-form-group
                                :label="$t('Person_Type') + ' *'"
                            >
                                <v-select
                                    v-model="selectedPaymentPersonType"
                                    :options="personTypeOptions"
                                    :reduce="(option) => option.value"
                                    :clearable="false"
                                    :placeholder="$t('Select_Person_Type')"
                                    @input="onPaymentPersonTypeChange"
                                />
                            </b-form-group>
                        </b-col>

                        <b-col md="6" class="mb-3">
                            <validation-provider
                                ref="paymentSentPersonProvider"
                                name="loanPeople"
                                :rules="{ required: true }"
                                :value="loan.loanPeople"
                                v-slot="{ valid, errors, validate }"
                            >
                                <b-form-group
                                    :label="$t('PERSON') + ' ' + '*'"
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
                                        v-model="loan.loanPeople"
                                        :reduce="(label) => label.value"
                                        :placeholder="$t('Choose_People')"
                                        :options="
                                            filteredPaymentPeopleOptions.map(
                                                (loanPerson) => ({
                                                    label: loanPerson.name,
                                                    value: loanPerson.id,
                                                })
                                            )
                                        "
                                        @input="(val) => validate(val)"
                                    />
                                    <b-form-invalid-feedback
                                        >{{ errors[0] }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
                            <validation-provider
                                name="moneyAccount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('MoneyAccount') + ' ' + '*'"
                                >
                                    <v-select
                                        :placeholder="
                                            $t('Choose_MoneyAccount')
                                        "
                                        v-model="loan.account_id"
                                        :options="
                                            moneyAccounts.map((account) => ({
                                                label: account.name,
                                                value: account.id,
                                            }))
                                        "
                                        :reduce="(account) => account.value"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        @input="
                                            (val) => {
                                                handlePaymentAccountChange(val);
                                                validationContext.validate(val);
                                            }
                                        "
                                        aria-describedby="currency-feedback"
                                    ></v-select>
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
                            <validation-provider
                                name="Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group :append="loan.currency">
                                    <b-form-input
                                        :placeholder="$t('Enter_Amount')"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="amount-feedback"
                                        label="Amount"
                                        v-model="loan.amount"
                                        @input="
                                            validationContext.validate($event)
                                        "
                                    ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="Rate-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" sm="12">
                            <validation-provider
                                name="Details"
                                :rules="{ required: false }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group :label="$t('Details')">
                                    <textarea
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
                                        class="form-control"
                                        v-model="loan.detail"
                                        rows="3"
                                    ></textarea>
                                    <b-form-invalid-feedback
                                        >{{ errors[0] }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="SubmitPaymentProcessing"
                                >{{ $t("submit") }}</b-button
                            >
                            <div
                                v-once
                                class="typo__p"
                                v-if="SubmitPaymentProcessing"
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

        <validation-observer ref="create_payment_received">
            <b-modal
                hide-footer
                size="lg"
                id="New_LoanPaymentReceived"
                :title="$t('Payment_Received')"
            >
                <b-form @submit.prevent="Submit_LoanPaymentReceived">
                    <b-row>
                        <b-col lg="6" md="6" sm="12">
                            <validation-provider
                                name="date"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('date') + ' ' + '*'">
                                    <b-form-input
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="date-feedback"
                                        type="date"
                                        v-model="loan.date"
                                        @input="
                                            validationContext.validate($event)
                                        "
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

                        <b-col md="6" class="mb-3">
                            <b-form-group
                                :label="$t('Person_Type') + ' *'"
                            >
                                <v-select
                                    v-model="selectedPaymentPersonType"
                                    :options="personTypeOptions"
                                    :reduce="(option) => option.value"
                                    :clearable="false"
                                    :placeholder="$t('Select_Person_Type')"
                                    @input="onPaymentPersonTypeChange"
                                />
                            </b-form-group>
                        </b-col>

                        <b-col md="6" class="mb-3">
                            <validation-provider
                                ref="paymentReceivedPersonProvider"
                                name="loanPeople"
                                :rules="{ required: true }"
                                :value="loan.loanPeople"
                                v-slot="{ valid, errors, validate }"
                            >
                                <b-form-group
                                    :label="$t('PERSON') + ' ' + '*'"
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
                                        v-model="loan.loanPeople"
                                        :reduce="(label) => label.value"
                                        :placeholder="$t('Choose_People')"
                                        :options="
                                            filteredPaymentPeopleOptions.map(
                                                (loanPerson) => ({
                                                    label: loanPerson.name,
                                                    value: loanPerson.id,
                                                })
                                            )
                                        "
                                        @input="(val) => validate(val)"
                                    />
                                    <b-form-invalid-feedback
                                        >{{ errors[0] }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
                            <validation-provider
                                name="moneyAccount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('MoneyAccount') + ' ' + '*'"
                                >
                                    <v-select
                                        :placeholder="
                                            $t('Choose_MoneyAccount')
                                        "
                                        v-model="loan.account_id"
                                        :options="
                                            moneyAccounts.map((account) => ({
                                                label: account.name,
                                                value: account.id,
                                            }))
                                        "
                                        :reduce="(account) => account.value"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        @input="
                                            (val) => {
                                                handlePaymentAccountChange(val);
                                                validationContext.validate(val);
                                            }
                                        "
                                        aria-describedby="currency-feedback"
                                    ></v-select>
                                    <b-form-invalid-feedback
                                        id="currency-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="6">
                            <validation-provider
                                name="Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group :append="loan.currency">
                                    <b-form-input
                                        :placeholder="$t('Enter_Amount')"
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="amount-feedback"
                                        label="Amount"
                                        v-model="loan.amount"
                                        @input="
                                            validationContext.validate($event)
                                        "
                                    ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="Rate-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" sm="12">
                            <validation-provider
                                name="Details"
                                :rules="{ required: false }"
                                v-slot="{ valid, errors }"
                            >
                                <b-form-group :label="$t('Details')">
                                    <textarea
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
                                        class="form-control"
                                        v-model="loan.detail"
                                        rows="3"
                                    ></textarea>
                                    <b-form-invalid-feedback
                                        >{{ errors[0] }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="SubmitPaymentProcessing"
                                >{{ $t("submit") }}</b-button
                            >
                            <div
                                v-once
                                class="typo__p"
                                v-if="SubmitPaymentProcessing"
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

    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Currency",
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
            search: "",
            limit: "10",
            LoanPeoples: [],
            loanPeopleOptions: [],
            moneyAccounts: [],
            editmode: false,
            currentCurrencyIndex: 0,
            selectedPersonType: "customer",
            selectedPaymentPersonType: "customer",
            SubmitPaymentProcessing: false,
            skipPaymentPersonReset: false,
            personTypeOptions: [
                { label: "Customer", value: "customer" },
                { label: "Supplier", value: "supplier" },
                { label: "User", value: "user" },
                { label: "Employee", value: "employee" },
                { label: "Other", value: "other" },
            ],
            peopleSuggestionMap: {
                customer: [],
                supplier: [],
                user: [],
                employee: [],
                other: [],
            },

            loanPeople: {
                id:"",
                name: "",
                type: "customer",
                phone_number: "",
                currency_id: "",
                email: "",
            },
            loan: {
                date: "",
                amount: "",
                account_id: "",
                currency: "USD",
                loanPeople: "",
                detail: "",
            },

        };
    },
    computed: {
        // processedData() {
        //     return this.LoanPeoples.map((row) => ({
        //         ...row,
        //         nameWithCurrency: `${row.name}  (${row.currency})`,
        //         amountWithCurrency: `${row.amount}  (${row.currency})`,
        //     }));
        // },
        currentNameSuggestions() {
            return this.peopleSuggestionMap[this.selectedPersonType] || [];
        },
        filteredPaymentPeopleOptions() {
            const peopleSource =
                Array.isArray(this.loanPeopleOptions) &&
                this.loanPeopleOptions.length
                    ? this.loanPeopleOptions
                    : this.LoanPeoples;

            if (!Array.isArray(peopleSource)) {
                return [];
            }

            const selectedType =
                this.selectedPaymentPersonType ||
                this.getDefaultPaymentPersonType();

            const filteredPeople = peopleSource.filter(
                (person) => this.resolvePaymentPersonType(person) === selectedType
            );

            return filteredPeople.length > 0
                ? filteredPeople
                : peopleSource;
        },
        columns() {
            return [
                {
                    label: this.$t("name"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("phoneNumber"),
                    field: "phone_number",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Person_Type"),
                    field: "type",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                // {
                //     label: this.$t("email"),
                //     field: "email",
                //     tdClass: "text-left",
                //     thClass: "text-left",
                // },

                {
                    label: this.$t("Balance"),
                    field: "balance",
                    tdClass: "text-left",
                    thClass: "text-left",
                },


                {
                    label: this.$t("currency"),
                    field: "currency",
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
                            .map((name) => String(name || "").trim())
                            .filter((name) => name !== "")
                    )
                );
            };

            if (!payload || typeof payload !== "object") {
                return {
                    customer: [],
                    supplier: [],
                    user: [],
                    employee: [],
                    other: [],
                };
            }

            return {
                customer: normalizeNames(payload.customer),
                supplier: normalizeNames(payload.supplier),
                user: normalizeNames(payload.user),
                employee: normalizeNames(payload.employee),
                other: normalizeNames(payload.other),
            };
        },

        inferPersonTypeByName(name) {
            const targetName = String(name || "").trim().toLowerCase();
            if (!targetName) {
                return "customer";
            }

            const hasName = (type) =>
                (this.peopleSuggestionMap[type] || []).some(
                    (item) => String(item || "").trim().toLowerCase() === targetName
                );

            if (hasName("customer")) {
                return "customer";
            }
            if (hasName("supplier")) {
                return "supplier";
            }
            if (hasName("user")) {
                return "user";
            }
            if (hasName("employee")) {
                return "employee";
            }

            return this.selectedPersonType || "customer";
        },

        onPersonTypeChange(value) {
            this.selectedPersonType = value || "customer";
            this.loanPeople.type = this.selectedPersonType;
        },

        getDefaultPaymentPersonType() {
            return this.personTypeOptions.length
                ? this.personTypeOptions[0].value
                : "customer";
        },

        resolvePaymentPersonType(person) {
            if (!person) {
                return this.getDefaultPaymentPersonType();
            }
            return (
                person.type ||
                this.inferPaymentPersonTypeByName(person.name) ||
                this.getDefaultPaymentPersonType()
            );
        },

        inferPaymentPersonTypeByName(name) {
            const targetName = String(name || "").trim().toLowerCase();
            if (!targetName) {
                return this.getDefaultPaymentPersonType();
            }

            const hasName = (type) =>
                (this.peopleSuggestionMap[type] || []).some(
                    (item) =>
                        String(item || "").trim().toLowerCase() === targetName
                );

            if (hasName("customer")) {
                return "customer";
            }
            if (hasName("supplier")) {
                return "supplier";
            }
            if (hasName("user")) {
                return "user";
            }
            if (hasName("employee")) {
                return "employee";
            }

            return (
                this.selectedPaymentPersonType ||
                this.getDefaultPaymentPersonType()
            );
        },

        onPaymentPersonTypeChange(value) {
            this.selectedPaymentPersonType =
                value || this.getDefaultPaymentPersonType();
            if (this.skipPaymentPersonReset) {
                this.skipPaymentPersonReset = false;
                return;
            }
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
                        account.id !== "" && String(account.name).trim() !== ""
                );
        },

        async loadMoneyAccountOptions() {
            try {
                const response = await axios.get(
                    "money_accounts?page=1&SortField=id&SortType=desc&search=&limit=500"
                );
                const payload =
                    response && response.data ? response.data : {};
                const moneyAccounts = this.normalizeLookupList(payload, [
                    "money_accounts",
                    "moneyAccounts",
                    "MoneyAccounts",
                    "accounts",
                    "Accounts",
                ]);

                this.moneyAccounts =
                    this.normalizeMoneyAccountOptions(moneyAccounts);
            } catch (error) {}
        },

        async loadPaymentLoanPeopleOptions(selectedPerson) {
            try {
                const response = await axios.get(
                    "loanPeople?page=1&SortField=id&SortType=desc&search=&limit=500"
                );
                const payload =
                    response && response.data ? response.data : {};
                const loanPeople = this.normalizeLookupList(payload, [
                    "loanPeople",
                    "loan_people",
                ]);

                this.loanPeopleOptions = this.normalizeCollection(loanPeople);
                this.peopleSuggestionMap = this.normalizeSuggestionMap(
                    payload.peopleSuggestions
                );
            } catch (error) {
                this.loanPeopleOptions = this.normalizeCollection(
                    this.LoanPeoples
                );
            }

            if (selectedPerson && selectedPerson.id !== undefined) {
                const exists = this.loanPeopleOptions.some(
                    (person) =>
                        String(person.id) === String(selectedPerson.id)
                );
                if (!exists) {
                    this.loanPeopleOptions = [
                        ...this.loanPeopleOptions,
                        selectedPerson,
                    ];
                }
            }
        },

        handlePaymentAccountChange(moneyAccountId) {
            const selectedAccount = this.moneyAccounts.find(
                (account) => String(account.id) === String(moneyAccountId)
            );

            this.loan.currency = selectedAccount
                ? selectedAccount.currency || this.loan.currency
                : this.loan.currency;
        },

        handleChangeCurrency(value) {
            const currencyId =
                value !== undefined ? value : this.loanPeople.currency_id;
            if (!Array.isArray(this.currencies) || this.currencies.length === 0) {
                this.currentCurrencyIndex = 0;
                return;
            }
            const index = this.currencies.findIndex(
                (currency) => String(currency.id) === String(currencyId)
            );
            this.currentCurrencyIndex = index >= 0 ? index : 0;
        },

        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_LoanPeople(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_LoanPeople(1);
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
            this.Get_LoanPeople(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_LoanPeople(this.serverParams.page);
        },

        //---- Validation State Form
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------------- Submit Validation Create & Edit Currency
        Submit_LoanPeople() {
            this.$refs.create_account.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    if (!this.editmode) {
                        this.Create_LoanPeople();
                    } else {
                        this.Update_LoanPeople();
                    }
                }
            });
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
        New_LoanPeople() {
            this.reset_Form();
            this.editmode = false;
            this.selectedPersonType = "customer";
            this.$bvModal.show("New_LoanPeople");
            this.$nextTick(() => {
                this.$refs.create_account && this.$refs.create_account.reset();
            });
        },

        // ----------------------------- Modal (Create Exchanges) -----------------------------\\
        New_Exchange() {
            this.$bvModal.show("New_Exchange");
        },

        //------------------------------ Modal (Update Currency) -------------------------------\\
        Edit_LoanPeople(loanPeople) {
            // console.log(loanPeople);
            // this.Get_LoanPeople(this.serverParams.page);
            this.reset_Form();
            const resolvedType =
                loanPeople.type || this.inferPersonTypeByName(loanPeople.name);
            this.loanPeople = {
                id: loanPeople.id || "",
                name: loanPeople.name || "",
                type: loanPeople.type || resolvedType,
                phone_number: loanPeople.phone_number || "",
                currency_id: loanPeople.currency_id || "",
                email: loanPeople.email || "",
            };
            this.selectedPersonType = resolvedType;

            this.editmode = true;

            this.$bvModal.show("New_LoanPeople");
            this.$nextTick(() => {
                this.$refs.create_account && this.$refs.create_account.reset();
                this.$refs.loanPeopleNameProvider &&
                    this.$refs.loanPeopleNameProvider.validate(
                        this.loanPeople.name
                    );
                this.$refs.loanPeopleCurrencyProvider &&
                    this.$refs.loanPeopleCurrencyProvider.validate(
                        this.loanPeople.currency_id
                    );
            });
        },

        reset_PaymentForm() {
            this.loan = {
                date: "",
                amount: "",
                account_id: "",
                currency: "USD",
                loanPeople: "",
                detail: "",
            };
            this.SubmitPaymentProcessing = false;
        },

        preparePaymentForm(loanPerson) {
            this.reset_PaymentForm();
            const resolvedType = this.resolvePaymentPersonType(loanPerson);
            this.skipPaymentPersonReset = true;
            this.selectedPaymentPersonType = resolvedType;
            if (loanPerson && loanPerson.id !== undefined) {
                this.loan.loanPeople = loanPerson.id;
            }
            if (loanPerson && loanPerson.currency) {
                this.loan.currency = loanPerson.currency;
            }
        },

        Open_PaymentSent(loanPerson) {
            if (this.$refs.create_payment_sent) {
                this.$refs.create_payment_sent.reset();
            }
            this.preparePaymentForm(loanPerson);
            Promise.all([
                this.loadMoneyAccountOptions(),
                this.loadPaymentLoanPeopleOptions(loanPerson),
            ]).finally(() => {
                this.$bvModal.show("New_LoanPaymentSent");
                this.$nextTick(() => {
                    if (this.$refs.create_payment_sent) {
                        this.$refs.create_payment_sent.reset();
                    }
                    const provider = this.$refs.paymentSentPersonProvider;
                    if (provider) {
                        if (this.loan.loanPeople) {
                            provider.validate(this.loan.loanPeople);
                        } else {
                            provider.reset();
                        }
                    }
                });
            });
        },

        Open_PaymentReceived(loanPerson) {
            if (this.$refs.create_payment_received) {
                this.$refs.create_payment_received.reset();
            }
            this.preparePaymentForm(loanPerson);
            Promise.all([
                this.loadMoneyAccountOptions(),
                this.loadPaymentLoanPeopleOptions(loanPerson),
            ]).finally(() => {
                this.$bvModal.show("New_LoanPaymentReceived");
                this.$nextTick(() => {
                    if (this.$refs.create_payment_received) {
                        this.$refs.create_payment_received.reset();
                    }
                    const provider = this.$refs.paymentReceivedPersonProvider;
                    if (provider) {
                        if (this.loan.loanPeople) {
                            provider.validate(this.loan.loanPeople);
                        } else {
                            provider.reset();
                        }
                    }
                });
            });
        },

        Submit_LoanPaymentSent() {
            if (!this.$refs.create_payment_sent) {
                return;
            }
            this.$refs.create_payment_sent.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    this.Create_LoanPaymentSent();
                }
            });
        },

        Submit_LoanPaymentReceived() {
            if (!this.$refs.create_payment_received) {
                return;
            }
            this.$refs.create_payment_received.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    this.Create_LoanPaymentReceived();
                }
            });
        },

        Create_LoanPaymentSent() {
            this.SubmitPaymentProcessing = true;
            axios
                .post("loanPaymentSent", {
                    loan: this.loan,
                })
                .then(() => {
                    this.SubmitPaymentProcessing = false;
                    this.$bvModal.hide("New_LoanPaymentSent");
                    this.Get_LoanPeople(this.serverParams.page);
                    this.makeToast(
                        "success",
                        this.$t("Create.TitleLoanPaymentSent"),
                        this.$t("Success")
                    );
                })
                .catch(() => {
                    this.SubmitPaymentProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        Create_LoanPaymentReceived() {
            this.SubmitPaymentProcessing = true;
            axios
                .post("loanPaymentReceived", {
                    loan: this.loan,
                })
                .then(() => {
                    this.SubmitPaymentProcessing = false;
                    this.$bvModal.hide("New_LoanPaymentReceived");
                    this.Get_LoanPeople(this.serverParams.page);
                    this.makeToast(
                        "success",
                        this.$t("Create.TitleLoanPaymentReceived"),
                        this.$t("Success")
                    );
                })
                .catch(() => {
                    this.SubmitPaymentProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //--------------------------Get ALL LoanPeoples ---------------------------\\

        Get_LoanPeople(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    // "money_accounts")
                    "loanPeople?page=" +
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
                    this.LoanPeoples = this.normalizeCollection(
                        response.data.loanPeople
                    );
                    this.currencies = this.normalizeCollection(
                        response.data.currencies
                    );
                    this.peopleSuggestionMap = this.normalizeSuggestionMap(
                        response.data.peopleSuggestions
                    );
                    this.totalRows = 10;
                    this.currentCurrencyIndex = 0;

                    // console.log(this.LoanPeoples);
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
        Create_LoanPeople() {
            this.SubmitProcessing = true;
            this.loanPeople.type = this.selectedPersonType || "customer";
            axios
                .post("loanPeople", {
                   loanPeople:this.loanPeople
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPeople");


                    this.makeToast(
                        "success",
                        this.$t("Create.TitleLoanPeople"),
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
        Update_LoanPeople() {
            this.SubmitProcessing = true;
            this.loanPeople.type = this.selectedPersonType || "customer";
            // console.log();
            axios
                .put("loanPeople/" + this.loanPeople.id, {
                    loanPeople :this.loanPeople
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_LoanPeople");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleLoanPeople"),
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
            this.loanPeople = {
                id: "",
                name: "",
                type: "customer",
                phone_number: "",
                email: "",
                currency_id: "",
            };
            this.selectedPersonType = "customer";
        },

        //--------------------------- Remove Money Account----------------\\
        Remove_LoanPeople(id) {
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
                        .delete("loanPeople/" + id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPeople"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPeople");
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
                        .post("loanPeople/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleLoanPeople"),
                                "success"
                            );

                            Fire.$emit("Delete_LoanPeople");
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
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_LoanPeople(1);

        Fire.$on("Event_LoanPeople", () => {
            setTimeout(() => {
                this.Get_LoanPeople(this.serverParams.page);
                this.$bvModal.hide("New_LoanPeople");
            }, 500);
        });

        Fire.$on("Delete_LoanPeople", () => {
            setTimeout(() => {
                this.Get_LoanPeople(this.serverParams.page);
            }, 500);
        });
        
        Fire.$on("Event_MoneyExchange", () => {
            setTimeout(() => {
                this.Get_LoanPeople(this.serverParams.page);
                this.$bvModal.hide("New_Exchange");
            }, 500);
        });
    },
};
</script>

