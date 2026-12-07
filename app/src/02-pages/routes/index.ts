import authRoutes from './auth'
import balanceTypesRoutes from './balanceTypes'
import callCenterRoutes from './callCenter'
import cashRegistersRoutes from './cashRegisters'
import categoriesRoutes from './categories'
import certificatesRoutes from './certificates'
import clientsRoutes from './clients'
import fiscalConditionsRoutes from './fiscalConditions'
import glovoMappingsRoutes from './glovoMappings'
import citiesRoutes from './cities'
import dashboardRoutes from './dashboard'
import deliveryMethodsRoutes from './deliveryMethods'
import discountsRoutes from './discounts'
import ingredientsRoutes from './ingredients'
import kitchensRoutes from './kitchens'
import optionsRoutes from './options'
import ordersRoutes from './orders'
import pagesRoutes from './pages'
import paymentMethodsRoutes from './paymentMethods'
import productsRoutes from './products'
import promocodesRoutes from './promocodes'
import promotionsRoutes from './promotions'
import regionsRoutes from './regions'
import shopsRoutes from './shops'
import streetsRoutes from './streets'
import tagsRoutes from './tags'
import usersRoutes from './users'
import zonesRoutes from './zones'

const routes = [
  ...dashboardRoutes,
  ...usersRoutes,
  ...shopsRoutes,
  ...regionsRoutes,
  ...citiesRoutes,
  ...streetsRoutes,
  ...kitchensRoutes,
  ...zonesRoutes,
  ...deliveryMethodsRoutes,
  ...paymentMethodsRoutes,
  ...categoriesRoutes,
  ...productsRoutes,
  ...ingredientsRoutes,
  ...optionsRoutes,
  ...tagsRoutes,
  ...promotionsRoutes,
  ...discountsRoutes,
  ...promocodesRoutes,
  ...certificatesRoutes,
  ...pagesRoutes,
  ...clientsRoutes,
  ...balanceTypesRoutes,
  ...ordersRoutes,
  ...cashRegistersRoutes,
  ...fiscalConditionsRoutes,
  ...glovoMappingsRoutes,
  ...callCenterRoutes,
  ...authRoutes
]

export { routes }
