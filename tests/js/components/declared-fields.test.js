import { parse } from 'acorn'
import { existsSync, readdirSync, readFileSync } from 'fs'
import { dirname, join, resolve } from 'path'
import { describe, expect, it } from 'vitest'

// Alpine's merged scope writes a field missing from the component's data onto the outermost x-data (a tk:form),
// so two instances would share it: every `this.<name> =` in a component or mixin needs `<name>` in its returned object.

const ROOT = resolve(import.meta.dirname, '../../../resources/js')

// Fields a component writes on purpose to an enclosing x-data that declares them.
const PARENT_FIELDS = {
  menuItem: ['value'] // tk:menu.choice-group's x-modelable value
}
const modules = new Map()

class NotAnObject extends Error {}

function resolveFile(from, source) {
  const base = resolve(dirname(from), source)

  return [base, `${base}.js`, join(base, 'index.js')].find((file) => file.endsWith('.js') && existsSync(file))
}

function load(file) {
  if (modules.has(file)) return modules.get(file)

  const ast = parse(readFileSync(file, 'utf8'), { ecmaVersion: 'latest', sourceType: 'module' })
  const module = { file, ast, functions: new Map(), imports: new Map(), exported: [] }

  for (const node of ast.body) {
    if (node.type === 'ImportDeclaration' && node.source.value.startsWith('.')) {
      node.specifiers.forEach((specifier) =>
        module.imports.set(specifier.local.name, {
          file: resolveFile(file, node.source.value),
          name: specifier.imported?.name ?? 'default'
        })
      )
    }

    const declaration = node.type === 'ExportNamedDeclaration' ? node.declaration : node

    if (declaration?.type === 'FunctionDeclaration') {
      module.functions.set(declaration.id.name, declaration)

      if (declaration !== node) module.exported.push(declaration)
    }
  }

  modules.set(file, module)

  return module
}

function children(node) {
  return Object.values(node)
    .flat()
    .filter((value) => value && typeof value.type === 'string')
}

function walk(node, visit, { into = () => true } = {}) {
  if (visit(node) === false) return

  children(node).forEach((child) => into(child) && walk(child, visit, { into }))
}

const isFunction = (node) => /Function/.test(node.type)

function findFunction(module, name) {
  if (module.functions.has(name)) return { module, fn: module.functions.get(name) }

  const imported = module.imports.get(name)

  if (imported?.file) return findFunction(load(imported.file), imported.name)

  return null
}

function findVariable(scope, name) {
  let found = null

  walk(scope, (node) => {
    if (found) return false
    if (node.type === 'VariableDeclarator' && node.id.type === 'Identifier' && node.id.name === name) found = node.init
  })

  return found
}

function returns(fn) {
  const found = []

  walk(
    fn.body,
    (node) => {
      if (node.type === 'ReturnStatement' && node.argument) found.push(node.argument)
    },
    { into: (node) => !isFunction(node) }
  )

  return fn.body.type === 'BlockStatement' ? found : [fn.body]
}

function keyName(property) {
  if (property.computed) return null

  return property.key.type === 'Identifier' ? property.key.name : String(property.key.value)
}

// The keys of a data object, its own object literals (whose methods are checked here) and the functions it spreads.
function describeObject(module, fn, expression, result, top = false) {
  if (expression.type === 'ObjectExpression') {
    result.objects.push(expression)

    expression.properties.forEach((property) => {
      if (property.type === 'SpreadElement') describeObject(module, fn, property.argument, result)
      else result.keys.add(keyName(property))
    })
  } else if (expression.type === 'Identifier') {
    const init = findVariable(fn, expression.name) ?? findVariable(module.ast, expression.name)

    if (!init) throw new Error(`${module.file}: can't resolve ${expression.name}`)

    describeObject(module, fn, init, result, top)
  } else if (expression.type === 'CallExpression' && expression.callee.type === 'Identifier') {
    const target = findFunction(module, expression.callee.name)

    if (!target) throw new Error(`${module.file}: can't resolve ${expression.callee.name}()`)

    const data = describeFunction(target.module, target.fn)

    data.keys.forEach((key) => result.keys.add(key))
    result.spread.push(target)
  } else if (top) {
    throw new NotAnObject()
  } else {
    throw new Error(`${module.file}:${expression.start}: can't resolve a ${expression.type} spread`)
  }
}

const described = new Map()

function describeFunction(module, fn) {
  if (!described.has(fn)) {
    const result = { keys: new Set(), objects: [], spread: [] }

    returns(fn).forEach((expression) => describeObject(module, fn, expression, result, true))
    described.set(fn, result)
  }

  return described.get(fn)
}

function assignedTargets(node, names) {
  if (!node) return

  if (node.type === 'MemberExpression' && node.object.type === 'ThisExpression' && !node.computed) {
    names.add(node.property.name)
  } else if (node.type === 'ArrayPattern') {
    node.elements.forEach((element) => assignedTargets(element, names))
  } else if (node.type === 'ObjectPattern') {
    node.properties.forEach((property) => assignedTargets(property.value ?? property.argument, names))
  } else if (node.type === 'AssignmentPattern' || node.type === 'RestElement') {
    assignedTargets(node.left ?? node.argument, names)
  }
}

// `this.<name>` written in the methods of the object's own literals: arrow functions keep that `this`, other functions don't.
function assignedFields(objects) {
  const names = new Set()

  objects.forEach((object) =>
    object.properties
      .filter((property) => property.type === 'Property' && isFunction(property.value))
      .forEach((property) =>
        walk(
          property.value.body,
          (node) => {
            if (node.type === 'AssignmentExpression') assignedTargets(node.left, names)
            if (node.type === 'UpdateExpression') assignedTargets(node.argument, names)

            if (
              node.type === 'CallExpression' &&
              node.callee.type === 'MemberExpression' &&
              node.callee.object.name === 'Object' &&
              node.callee.property.name === 'assign' &&
              node.arguments[0]?.type === 'ThisExpression' &&
              node.arguments[1]?.type === 'ObjectExpression'
            ) {
              node.arguments[1].properties.forEach((property) => names.add(keyName(property)))
            }
          },
          { into: (node) => node.type === 'ArrowFunctionExpression' || !isFunction(node) }
        )
      )
  )

  return names
}

function undeclaredFields() {
  const queue = []

  for (const folder of ['components', 'mixins']) {
    readdirSync(join(ROOT, folder))
      .filter((name) => name.endsWith('.js'))
      .forEach((name) => {
        const module = load(join(ROOT, folder, name))

        module.exported.forEach((fn) => queue.push({ module, fn, required: folder === 'components' }))
      })
  }

  const seen = new Set()
  const problems = []

  while (queue.length) {
    const { module, fn, required } = queue.shift()

    if (seen.has(fn)) continue

    seen.add(fn)

    let data

    try {
      data = describeFunction(module, fn)
    } catch (error) {
      if (error instanceof NotAnObject && !required) continue

      throw error
    }

    data.spread.forEach((target) => queue.push({ ...target, required: true }))

    assignedFields(data.objects).forEach((name) => {
      if (!data.keys.has(name) && !PARENT_FIELDS[fn.id.name]?.includes(name))
        problems.push(`${module.file.slice(ROOT.length + 1)} ${fn.id.name}: ${name}`)
    })
  }

  return { problems, checked: seen.size }
}

describe('component data', () => {
  it('declares every field its methods assign', () => {
    const { problems, checked } = undeclaredFields()

    expect(checked).toBeGreaterThan(70)
    expect(problems).toEqual([])
  })
})
