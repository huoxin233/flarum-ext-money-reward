const path = require('path');

module.exports = require('@flarum/jest-config')({
  setupFilesAfterEnv: [path.resolve(__dirname, 'tests/setup.ts')],
  moduleNameMapper: {
    '^flarum/forum/app$': '<rootDir>/tests/mocks/app.ts',
    '^flarum/admin/app$': '<rootDir>/tests/mocks/app.ts',
    '^flarum/common/Component$': '<rootDir>/tests/mocks/Component.ts',
    '^flarum/common/Model$': '<rootDir>/tests/mocks/Model.ts',
    '^flarum/common/extend$': '<rootDir>/tests/mocks/extend.ts',
    '^flarum/common/extenders$': '<rootDir>/tests/mocks/extenders.ts',
    '^flarum/common/components/Button$': '<rootDir>/tests/mocks/BasicComponent.ts',
    '^flarum/common/components/Link$': '<rootDir>/tests/mocks/Link.ts',
    '^flarum/common/components/LinkButton$': '<rootDir>/tests/mocks/Link.ts',
    '^flarum/common/components/LoadingIndicator$': '<rootDir>/tests/mocks/BasicComponent.ts',
    '^flarum/common/components/Modal$': '<rootDir>/tests/mocks/Modal.ts',
    '^flarum/common/components/Switch$': '<rootDir>/tests/mocks/Switch.ts',
    '^flarum/forum/components/Notification$': '<rootDir>/tests/mocks/Notification.ts',
    '^flarum/forum/components/UserPage$': '<rootDir>/tests/mocks/UserPage.ts',
    '^flarum/common/utils/extractText$': '<rootDir>/tests/mocks/extractText.ts',
    '^flarum/common/helpers/(avatar|humanTime|icon|username)$': '<rootDir>/tests/mocks/helpers.ts',
  },
});
