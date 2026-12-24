/** The ways out of Kani, in the order they are shown. */
export const channels = ['email', 'push', 'whatsapp'] as const;

export type Channel = (typeof channels)[number];

export type Category = 'account' | 'courses' | 'announcements' | 'discussions' | 'assignments' | 'deadlines' | 'exams' | 'grades' | 'administration';
