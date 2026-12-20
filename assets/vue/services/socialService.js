import baseService from "./baseService"

const API_URL = "/social-network"

async function getUserProfile(userId) {
  return baseService.get(`${API_URL}/user-profile/${userId}`)
}

/**
 * Performs a group membership action (join, leave, accept, deny, ...).
 * @param {Object|FormData} payload
 * @returns {Promise<Object>}
 */
async function readExportError(error) {
  const data = error?.response?.data
  if (data instanceof Blob) {
    try {
      const parsed = JSON.parse(await data.text())
      return new Error(parsed.message || "The export could not be completed.")
    } catch {
      return new Error("The export could not be completed.")
    }
  }

  return new Error(data?.message || error.message || "The export could not be completed.")
}

export default {
  async fetchPersonalDataExportOptions() {
    return await baseService.get(`${API_URL}/personal-data/export-options`)
  },

  async downloadPersonalData({ password, csrfToken, format = "json" }) {
    try {
      const response = await baseService.postRaw(
        `${API_URL}/personal-data/export-download`,
        { password, csrf_token: csrfToken, format },
        { responseType: "blob" },
      )

      const disposition = response.headers["content-disposition"] || response.headers["Content-Disposition"] || ""
      let filename = format === "xml" ? "livelms-personal-data.xml" : "livelms-personal-data.json"
      const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition)
      if (match) {
        filename = decodeURIComponent(match[1])
      }

      const url = URL.createObjectURL(response.data)
      const link = document.createElement("a")
      link.href = url
      link.download = filename
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
    } catch (error) {
      throw await readExportError(error)
    }
  },

  async sendPersonalDataToUrl({ password, csrfToken, url }) {
    try {
      return await baseService.post(`${API_URL}/personal-data/export-to-url`, {
        password,
        csrf_token: csrfToken,
        url,
      })
    } catch (error) {
      throw await readExportError(error)
    }
  },

  async fetchPersonalData(userId) {
    try {
      const data = await baseService.get(`${API_URL}/personal-data/${userId}`)

      return data.personalData
    } catch (error) {
      console.error("Error fetching personal data:", error)
      throw error
    }
  },

  async fetchTermsAndConditions(userId, { accepted = false } = {}) {
    try {
      const url = accepted
        ? `${API_URL}/terms-and-conditions/${userId}?accepted=1`
        : `${API_URL}/terms-and-conditions/${userId}`

      const data = await baseService.get(url)

      return {
        items: data?.terms ?? [],
        date_text: data?.date_text ?? "",
        version: data?.version ?? null,
        language_id: data?.language_id ?? null,
        showing_accepted: data?.showing_accepted ?? false,
      }
    } catch (error) {
      console.error("Error fetching terms and conditions:", error)
      throw error
    }
  },

  async fetchLegalStatus(userId) {
    try {
      return await baseService.get(`${API_URL}/legal-status/${userId}`)
    } catch (error) {
      console.error("Error fetching legal status:", error)
      throw error
    }
  },

  async submitPrivacyRequest({ userId, explanation, requestType }) {
    try {
      return await baseService.post(`${API_URL}/handle-privacy-request`, {
        explanation,
        userId,
        requestType,
      })
    } catch (error) {
      console.error("Error submitting privacy request:", error)
      throw error
    }
  },

  async submitAcceptTerm(userId) {
    try {
      return await baseService.post(`${API_URL}/send-legal-term`, {
        userId,
      })
    } catch (error) {
      console.error("Error accepting the term:", error)
      throw error
    }
  },

  async revokeAcceptTerm(userId) {
    try {
      return await baseService.post(`${API_URL}/delete-legal`, {
        userId,
      })
    } catch (error) {
      console.error("Error revoking acceptance:", error)
      throw error
    }
  },

  async checkTermsRestrictions(userId) {
    try {
      return await baseService.get(`${API_URL}/terms-restrictions/${userId}`)
    } catch (error) {
      console.error("Error checking terms restrictions:", error)
      throw error
    }
  },

  getUserProfile,
}
