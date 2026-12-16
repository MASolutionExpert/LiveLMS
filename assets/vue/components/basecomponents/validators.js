// common validators across base components

import { livelmsIconToClass } from "./LiveLMSIcons"

export const iconValidator = (value) => {
  if (typeof value !== "string") {
    return false
  }

  return Object.keys(livelmsIconToClass).includes(value)
}

export const sizeValidator = (value) => {
  if (typeof value !== "string") {
    return false
  }

  return ["normal", "small", "large"].includes(value)
}

export const buttonTypeValidator = (value) => {
  if (typeof value !== "string") {
    return false
  }

  const baseTypes = [
    "primary",
    "primary-alternative",
    "secondary",
    "success",
    "info",
    "warning",
    "danger",
    "tertiary",
    "tertiary-alternative",
  ]

  return baseTypes.includes(value) || baseTypes.includes(value.replace("-text", ""))
}
