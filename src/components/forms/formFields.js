
/**
 * @typedef {Object} FormOption
 * @property {string} label
 * @property {string} value
 */

/**
 * @typedef {Object} FormField
 * @property {string} name
 * @property {string} label
 * @property {
 *   "text" |
 *   "email" |
 *   "tel" |
 *   "number" |
 *   "url" |
 *   "password" |
 *   "search" |
 *   "date" |
 *   "time" |
 *   "datetime-local" |
 *   "month" |
 *   "week" |
 *   "color" |
 *   "file" |
 *   "hidden" |
 *   "checkbox" |
 *   "radio" |
 *   "range" |
 *   "submit" |
 *   "reset" |
 *   "button" |
 *   "textarea" |
 *   "select"
 * } [type]
 * @property {string} [placeholder]
 * @property {boolean} [required]
 * @property {"full" | "half"} [width]
 * @property {number} [rows]
 * @property {FormOption[]} [options]
 */

/** @type {Record<string, FormField>} */
export const formFieldConfig = {
  fullName: {
    name: "fullName",
    label: "Full Name",
    type: "text",
    placeholder: "Enter your full name",
    required: true,
    width: "half",
  },

  email: {
    name: "email",
    label: "Email",
    type: "email",
    placeholder: "name@company.com",
    required: true,
    width: "half",
  },

  company: {
    name: "company",
    label: "Company",
    type: "text",
    placeholder: "Enter company name",
    required: false,
    width: "full",
  },

  whereDidYouHearAboutUs: {
  name: "whereDidYouHearAboutUs",
  label: "Where did you hear about us?",
  type: "text",
  placeholder: "Tell us where you heard about us",
  required: false,
  width: "full",
},

  currentRole: {
  name: "currentRole",
  label: "Current Role",
  type: "text",
  placeholder: "What is your current role?",
  required: false,
  width: "full",
},

jobRoles: {
  name: "jobRoles",
  label: "Which roles are you interested in?",
  type: "multiselect",
  placeholder: "Hold Ctrl (Windows) or Command (Mac) to select multiple roles.",
  required: false,
  width: "full",
  options: [
    { label: "Intern", value: "Intern" },
    { label: "Software Engineer", value: "Software Engineer" },
    { label: "Frontend Engineer", value: "Frontend Engineer" },
    { label: "Backend Engineer", value: "Backend Engineer" },
    { label: "Business Analyst", value: "Business Analyst" },
    { label: "Quality Assurance Engineer", value: "Quality Assurance Engineer" },
    { label: "User Experience Engineer", value: "User Experience Engineer" },
    { label: "User Interface Designer", value: "User Interface Designer" },
    { label: "Scrum Master", value: "Scrum Master" },
    { label: "Project Manager", value: "Project Manager" },
    { label: "Product Manager", value: "Product Manager" },
    { label: "Technical Lead", value: "Technical Lead" },
    { label: "Team Lead", value: "Team Lead" },
    { label: "Solution Architect", value: "Solution Architect" },
    { label: "Software Development Manager", value: "Software Development Manager" },
    { label: "DevOps Engineer", value: "DevOps Engineer" },
    { label: "Security Engineer", value: "Security Engineer" },
    { label: "Machine Learning Engineer", value: "Machine Learning Engineer" },
    { label: "Mobile Engineer", value: "Mobile Engineer" },
  ],
},

  phone: {
    name: "phone",
    label: "Phone",
    type: "tel",
    placeholder: "Enter phone number",
    required: false,
    width: "full",
  },

  message: {
    name: "message",
    label: "Message",
    type: "textarea",
    placeholder: "Type your message",
    required: true,
    width: "full",
    rows: 4,
  },

transcript: {
  name: "transcript",
  label: "Upload your academic transcript",
  type: "file",
  accept: ".pdf,application/pdf",
  placeholder: "PDF format only.",
  required: true,
  width: "full",
},
};

/** @type {FormField[]} */
export const formFields = Object.values(formFieldConfig);
