import { ref } from "vue"
import adminService from "../../services/adminService"

export function useIndexBlocks() {
  const blockUsers = ref(null)
  const blockCourses = ref(null)
  const blockSessions = ref(null)
  const blockGradebook = ref(null)
  const blockSkills = ref(null)
  const blockPrivacy = ref(null)
  const blockSettings = ref(null)
  const blockPlatform = ref(null)
  const blockSecurity = ref(null)
  const blockTracking = ref(null)
  const blockPlugins = ref(null)
  const blockHealthCheck = ref(null)
  const blockRooms = ref(null)

  async function loadBlocks() {
    const blocks = await adminService.findBlocks()

    blockUsers.value = blocks.users || null
    blockCourses.value = blocks.courses || null
    blockSessions.value = blocks.sessions || null
    blockGradebook.value = blocks.gradebook || null
    blockSkills.value = blocks.skills || null
    blockPrivacy.value = blocks.data_privacy || null
    blockTracking.value = blocks.tracking || null
    blockSettings.value = blocks.settings || null
    blockPlatform.value = blocks.platform || null
    blockSecurity.value = blocks.security || null
    blockPlugins.value = blocks.plugins || null
    blockHealthCheck.value = blocks.health_check || null
    blockRooms.value = blocks.rooms || null
  }

  return {
    blockUsers,
    blockCourses,
    blockSessions,
    blockGradebook,
    blockSkills,
    blockPrivacy,
    blockSettings,
    blockPlatform,
    blockTracking,
    blockSecurity,
    loadBlocks,
    blockPlugins,
    blockHealthCheck,
    blockRooms,
  }
}
