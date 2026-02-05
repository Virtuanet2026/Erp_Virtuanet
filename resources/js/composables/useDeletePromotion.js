import { router } from '@inertiajs/vue3'
import { useConfirm } from 'primevue/useconfirm'

export function useDeletePromotion() {
    const confirm = useConfirm()

    const deletePromotion = (promotion) => {
        confirm.require({
            header: 'Eliminar promoción',
            message: `Esta acción eliminará definitivamente la promoción "${promotion.nombre}".
            ¿Desea confirmar la eliminación?`,
            icon: 'pi pi-exclamation-triangle',
            acceptLabel: 'Sí, eliminar',
            rejectLabel: 'Cancelar',
            acceptClass: 'p-button-danger',
            rejectClass: 'p-button-text',
            accept: () => {
                router.delete(route('promotions.destroy', promotion.id), {
                    preserveScroll: true,
                })
            },
        })
    }

    return { deletePromotion }
}
