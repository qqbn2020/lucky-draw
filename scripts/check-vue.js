/**
 * 轻量校验 uni-app 的 .vue 单文件：模板 + 脚本能否被 Vue 编译器接受
 * 用法: node check-vue.js <dir>
 */
const fs = require('fs');
const path = require('path');
const { parse, compileTemplate, compileScript } = require('C:/dev/ai/lucky-draw/.tmp_npm/node_modules/@vue/compiler-sfc');

const root = process.argv[2] || '.';
const files = [];

(function walk(dir) {
    for (const name of fs.readdirSync(dir)) {
        const full = path.join(dir, name);
        const stat = fs.statSync(full);
        if (stat.isDirectory()) {
            if (name === 'node_modules' || name === 'unpackage') continue;
            walk(full);
        } else if (name.endsWith('.vue')) {
            files.push(full);
        }
    }
})(root);

let failed = 0;

for (const file of files) {
    const source = fs.readFileSync(file, 'utf8');
    const { descriptor, errors } = parse(source, { filename: file });

    if (errors.length) {
        failed++;
        console.log(`FAIL parse ${file}`);
        errors.forEach((e) => console.log('   ', e.message));
        continue;
    }

    // 脚本块
    if (descriptor.script || descriptor.scriptSetup) {
        try {
            compileScript(descriptor, { id: file });
        } catch (e) {
            failed++;
            console.log(`FAIL script ${file}: ${e.message}`);
            continue;
        }
    }

    // 模板块
    if (descriptor.template) {
        const res = compileTemplate({
            source: descriptor.template.content,
            filename: file,
            id: file
        });
        if (res.errors && res.errors.length) {
            failed++;
            console.log(`FAIL template ${file}`);
            res.errors.forEach((e) => console.log('   ', e.message || e));
            continue;
        }
    }

    console.log(`OK   ${path.relative(root, file)}`);
}

console.log(`\n${files.length} files, ${failed} failed`);
process.exit(failed ? 1 : 0);