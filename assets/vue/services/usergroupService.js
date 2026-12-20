import baseService from "./baseService"

export default {
  /**
   * @param {string} searchTerm
   * @returns {Promise<{totalItems, items}>}
   */
  search: async (searchTerm) => {
    return await baseService.getCollection("/api/usergroups/search", {
      search: searchTerm,
    })
  },

}
