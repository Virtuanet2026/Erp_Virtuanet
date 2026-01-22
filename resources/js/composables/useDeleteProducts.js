import { router } from '@inertiajs/vue3'
import { useConfirm } from 'primevue/useconfirm'

export function useDeleteProduct() {
    const confirm = useConfirm()

    const deleteProduct = (product) => {
        confirm.require({
            header: 'Eliminar producto',
            message: `¿Estás seguro de que deseas eliminar el producto "${product.name}"?
            El producto dejará de estar disponible para ventas, compras o reportes.`,
            icon: 'pi pi-exclamation-triangle',
            acceptLabel: 'Sí, eliminar',
            rejectLabel: 'Cancelar',
            acceptClass: 'p-button-danger',
            rejectClass: 'p-button-text',
            accept: () => {
                router.delete(route('products.destroy', product.id), {
                    preserveScroll: true,
                })
            },
        })
    }

    return { deleteProduct }
}
