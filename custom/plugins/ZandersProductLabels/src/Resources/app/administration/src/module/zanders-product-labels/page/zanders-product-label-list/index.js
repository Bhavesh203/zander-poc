import template from './zanders-product-label-list.html.twig';

const { Component, Data: { Criteria } } = Shopware;

Component.register('zanders-product-label-list', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            items: null,
            isLoading: false,
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('zanders_product_label');
        },
        columns() {
            return [
                { property: 'name', label: 'Name', routerLink: 'zanders.product.labels.detail', primary: true },
                { property: 'text', label: 'Label Text' },
                { property: 'position', label: 'Position' },
                { property: 'shape', label: 'Shape' },
                { property: 'priority', label: 'Priority' },
                { property: 'active', label: 'Active' },
            ];
        },
    },

    created() {
        this.loadItems();
    },

    methods: {
        loadItems() {
            this.isLoading = true;
            const criteria = new Criteria();
            criteria.addSorting(Criteria.sort('priority', 'DESC'));
            this.repository.search(criteria, Shopware.Context.api).then((res) => {
                this.items = res;
                this.isLoading = false;
            });
        },
    },
});

