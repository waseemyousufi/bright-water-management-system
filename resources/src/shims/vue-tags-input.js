import VueTagsInput from '@johmun/vue-tags-input/dist/vue-tags-input.js';

const originalInitTags =
  VueTagsInput &&
  VueTagsInput.methods &&
  typeof VueTagsInput.methods.initTags === 'function'
    ? VueTagsInput.methods.initTags
    : null;

if (originalInitTags) {
  VueTagsInput.methods.initTags = function initTagsPatched(...args) {
    if (!this._events) {
      this._events = {};
    }
    return originalInitTags.apply(this, args);
  };
}

export default VueTagsInput;
