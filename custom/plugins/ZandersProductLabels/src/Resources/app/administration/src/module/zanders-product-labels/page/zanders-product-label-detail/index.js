import template from './zanders-product-label-detail.html.twig';

const { Component, Mixin } = Shopware;

Component.register('zanders-product-label-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            item: null,
            isLoading: false,
            processSuccess: false,
            positionOptions: [
                { value: 'top-left', label: 'Top Left' },
                { value: 'top-right', label: 'Top Right' },
                { value: 'bottom-left', label: 'Bottom Left' },
                { value: 'bottom-right', label: 'Bottom Right' },
            ],
            shapeOptions: [
                { value: 'rounded', label: 'Rounded (4px)' },
                { value: 'pill', label: 'Pill' },
                { value: 'square', label: 'Square' },
            ],
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('zanders_product_label');
        },
        labelId() {
            return this.$route.params.id || null;
        },
    },

    created() {
        this.loadItem();
    },

    methods: {
        loadItem() {
            if (!this.labelId) {
                this.item = this.repository.create(Shopware.Context.api);
                this.item.bgColor = '#991020';
                this.item.textColor = '#ffffff';
                this.item.position = 'top-left';
                this.item.shape = 'rounded';
                this.item.priority = 0;
                this.item.active = true;
                return;
            }
            this.isLoading = true;
            this.repository.get(this.labelId, Shopware.Context.api).then((entity) => {
                this.item = entity;
                this.isLoading = false;
            });
        },

        onSave() {
            this.isLoading = true;
            this.repository.save(this.item, Shopware.Context.api).then(() => {
                this.isLoading = false;
                this.processSuccess = true;
                this.createNotificationSuccess({ message: 'Product label saved.' });
                if (!this.labelId) {
                    this.$router.push({ name: 'zanders.product.labels.detail', params: { id: this.item.id } });
                }
            }).catch((err) => {
                this.isLoading = false;
                this.createNotificationError({ message: err?.message || 'Error saving label.' });
            });
        },
    },
});

