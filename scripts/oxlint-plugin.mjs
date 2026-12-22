/* Project rule: compose, never inherit. No npm rule covers all of this. */
const noInheritance = {
    meta: {
        type: 'problem',
        messages: {
            class: 'Use functions and composition. Classes are not used in the front end.',
            interface: 'Combine types with "&" instead of extending an interface.',
        },
    },
    create(context) {
        const reportClass = (node) => {
            context.report({ node, messageId: 'class' });
        };

        return {
            ClassDeclaration: reportClass,
            ClassExpression: reportClass,
            TSInterfaceDeclaration(node) {
                if (node.extends.length > 0) {
                    context.report({ node, messageId: 'interface' });
                }
            },
        };
    },
};

export default { meta: { name: 'kani' }, rules: { 'no-inheritance': noInheritance } };
