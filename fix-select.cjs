const fs = require('fs');
const path = require('path');

function walk(dir) {
    let results = [];
    const list = fs.readdirSync(dir);
    list.forEach(function(file) {
        file = path.join(dir, file);
        const stat = fs.statSync(file);
        if (stat && stat.isDirectory()) { 
            results = results.concat(walk(file));
        } else { 
            if (file.endsWith('.vue')) {
                results.push(file);
            }
        }
    });
    return results;
}

const vueFiles = walk('resources/js');

vueFiles.forEach(file => {
    let content = fs.readFileSync(file, 'utf8');
    let changed = false;

    // We want to add px-4 to all select tags classes if missing.
    // A simple way is to replace 'py-2.5' with 'px-4 py-2.5' inside select class attributes,
    // but only if 'px-' is not already there.
    
    // Regex to match <select ... class="..." ... >
    const selectRegex = /<select([^>]*?)class="([^"]*?)"([^>]*?)>/g;
    
    content = content.replace(selectRegex, (match, p1, p2, p3) => {
        let classes = p2;
        if (!classes.includes('px-') && !classes.includes('pl-') && !classes.includes('p-')) {
            // Add px-4
            classes = classes.replace('py-2.5', 'px-4 py-2.5');
            // If py-2.5 wasn't there but it's a select, maybe we just append px-4
            if (!classes.includes('px-4')) {
                classes += ' px-4';
            }
            changed = true;
            return `<select${p1}class="${classes}"${p3}>`;
        }
        return match;
    });

    if (changed) {
        fs.writeFileSync(file, content, 'utf8');
        console.log(`Updated ${file}`);
    }
});
