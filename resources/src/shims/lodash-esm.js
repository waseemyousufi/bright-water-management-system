import lodashCjs from 'lodash/lodash.js';

const lodash = lodashCjs && lodashCjs.default ? lodashCjs.default : lodashCjs;

export const forEach = lodash.forEach;
export const findIndex = lodash.findIndex;
export const orderBy = lodash.orderBy;
export const cloneDeep = lodash.cloneDeep;
export default lodash;
